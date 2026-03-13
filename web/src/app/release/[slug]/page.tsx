import { getDb } from "@/lib/db";
import type { Metadata } from "next";
import { notFound } from "next/navigation";

type Params = {
  slug: string;
};

type ReleaseRow = {
  release_id: string;
  artist: string;
  title: string;
  cover_image: string | null;
  platform_links: string;
};

const PLATFORMS: Record<
  string,
  { name: string; icon: string; className: string; logo: string }
> = {
  spotify: {
    name: "Spotify",
    icon: "fab fa-spotify",
    className: "spotify-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/8/84/Spotify_icon.svg/1024px-Spotify_icon.svg.png",
  },
  apple: {
    name: "Apple Music",
    icon: "fab fa-apple",
    className: "apple-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Apple_Music_icon.svg/1024px-Apple_Music_icon.svg.png",
  },
  yandex: {
    name: "Яндекс Музыка",
    icon: "fab fa-yandex",
    className: "yandex-bg",
    logo:
      "https://play-lh.googleusercontent.com/5YEh0Y2qcx-9Mxsa5MQv5ic4vQv5t5Q8NeH2JvLd76-0Fz3Vb8BqX9x5qZ5qZ5qZ5qZ=w240-h240-rw",
  },
  vk: {
    name: "VK Музыка",
    icon: "fab fa-vk",
    className: "vk-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/2/21/VK.com-logo.svg/1024px-VK.com-logo.svg.png",
  },
  youtube: {
    name: "YouTube Music",
    icon: "fab fa-youtube",
    className: "youtube-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/0/09/YouTube_full-color_icon_%282017%29.svg/1024px-YouTube_full-color_icon_%282017%29.svg.png",
  },
  deezer: {
    name: "Deezer",
    icon: "fab fa-deezer",
    className: "deezer-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/2/2b/Deezer_logo.svg/1024px-Deezer_logo.svg.png",
  },
  soundcloud: {
    name: "SoundCloud",
    icon: "fab fa-soundcloud",
    className: "soundcloud-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/1/1a/SoundCloud_logo.svg/1024px-SoundCloud_logo.svg.png",
  },
  tidal: {
    name: "Tidal",
    icon: "fas fa-water",
    className: "tidal-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/7/7a/Tidal_logo.svg/1024px-Tidal_logo.svg.png",
  },
  amazon: {
    name: "Amazon Music",
    icon: "fab fa-amazon",
    className: "amazon-bg",
    logo:
      "https://upload.wikimedia.org/wikipedia/commons/thumb/a/a9/Amazon_logo.svg/1024px-Amazon_logo.svg.png",
  },
  zvuk: {
    name: "Звук",
    icon: "fas fa-headphones",
    className: "zvuk-bg",
    logo: "https://zvuk.com/static/images/logo-white.svg",
  },
};

async function fetchRelease(slugParam: string): Promise<ReleaseRow | null> {
  const db = getDb();

  // slugParam может быть либо slug, либо комбинацией slug-shortId, либо legacy id
  // логику разбора берем из release.php
  const slugPathClean = slugParam.trim();

  // Проверяем наличие поля slug
  const [slugColumns] = await db.query<any[]>(
    "SHOW COLUMNS FROM releases LIKE 'slug'",
  );
  const hasSlug = Array.isArray(slugColumns) && slugColumns.length > 0;

  let row: ReleaseRow | undefined;

  if (slugPathClean) {
    const lastDash = slugPathClean.lastIndexOf("-");
    if (lastDash !== -1 && lastDash < slugPathClean.length - 1) {
      const potentialShortId = slugPathClean.slice(lastDash + 1);
      const potentialSlug = slugPathClean.slice(0, lastDash);
      if (/^[a-zA-Z0-9]{6}$/.test(potentialShortId)) {
        if (hasSlug) {
          const [rows] = await db.execute<ReleaseRow[]>(
            "SELECT release_id, artist, title, cover_image, platform_links FROM releases WHERE slug = ? AND short_id = ?",
            [potentialSlug, potentialShortId],
          );
          row = rows[0];
        } else {
          const [rows] = await db.execute<ReleaseRow[]>(
            "SELECT release_id, artist, title, cover_image, platform_links FROM releases WHERE release_id = ?",
            [slugPathClean],
          );
          row = rows[0];
        }
      } else {
        if (hasSlug) {
          const [rows] = await db.execute<ReleaseRow[]>(
            "SELECT release_id, artist, title, cover_image, platform_links FROM releases WHERE slug = ?",
            [slugPathClean],
          );
          row = rows[0];
        } else {
          const [rows] = await db.execute<ReleaseRow[]>(
            "SELECT release_id, artist, title, cover_image, platform_links FROM releases WHERE release_id = ?",
            [slugPathClean],
          );
          row = rows[0];
        }
      }
    } else {
      if (hasSlug) {
        const [rows] = await db.execute<ReleaseRow[]>(
          "SELECT release_id, artist, title, cover_image, platform_links FROM releases WHERE slug = ?",
          [slugPathClean],
        );
        row = rows[0];
      } else {
        const [rows] = await db.execute<ReleaseRow[]>(
          "SELECT release_id, artist, title, cover_image, platform_links FROM releases WHERE release_id = ?",
          [slugPathClean],
        );
        row = rows[0];
      }
    }
  }

  if (!row) return null;
  return row;
}

export async function generateMetadata({
  params,
}: {
  params: Params;
}): Promise<Metadata> {
  const release = await fetchRelease(params.slug);
  if (!release) {
    return {
      title: "Релиз не найден",
    };
  }

  return {
    title: `${release.artist} — ${release.title}`,
    description: `Слушай ${release.title} от ${release.artist} на всех площадках`,
  };
}

export default async function ReleasePage({ params }: { params: Params }) {
  const release = await fetchRelease(params.slug);
  if (!release) {
    notFound();
  }

  const platformLinks: Record<string, string> = (() => {
    try {
      return JSON.parse(release.platform_links ?? "{}");
    } catch {
      return {};
    }
  })();

  // SITE_URL нужен только чтобы превратить относительные ссылки обложки в абсолютные
  const siteUrl = process.env.NEXT_PUBLIC_SITE_URL || "";
  let coverUrl = release.cover_image || "";
  if (coverUrl && !/^https?:\/\//i.test(coverUrl) && siteUrl) {
    coverUrl = `${siteUrl.replace(/\/$/, "")}/${coverUrl.replace(/^\//, "")}`;
  }

  return (
    <html lang="ru">
      <head>
        <meta charSet="UTF-8" />
        <meta
          name="viewport"
          content="width=device-width, initial-scale=1.0"
        />
      </head>
      <body>
        <div className="bg-gradient"></div>
        <div className="container">
          <div className="release-card">
            <div className="cover-container">
              {coverUrl ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img
                  src={coverUrl}
                  alt={`${release.artist} - ${release.title}`}
                  onError={(e) => {
                    const target = e.currentTarget;
                    const parent = target.parentElement;
                    if (!parent) return;
                    parent.innerHTML =
                      "<div class='cover-placeholder'><i class='fas fa-compact-disc'></i><p style='font-size:0.8rem;margin-top:10px;color:#ff4444;'>Ошибка загрузки обложки</p></div>";
                  }}
                />
              ) : (
                <div className="cover-placeholder">
                  <i className="fas fa-compact-disc"></i>
                </div>
              )}
            </div>
            <div className="release-info">
              <h1 className="artist-name">{release.artist}</h1>
              <p className="release-title">{release.title}</p>
            </div>
            <div className="platforms">
              {Object.entries(platformLinks).map(([key, url]) => {
                if (!url) return null;
                const config = PLATFORMS[key];
                if (!config) return null;
                return (
                  <a
                    key={key}
                    href={url}
                    className="platform-link"
                    target="_blank"
                    rel="noreferrer"
                    data-platform={key}
                    data-release-id={release.release_id}
                    onClick={async (e) => {
                      // фоновый трекинг клика
                      try {
                        await fetch("/api/track-click", {
                          method: "POST",
                          headers: { "Content-Type": "application/json" },
                          body: JSON.stringify({
                            release_id: release.release_id,
                            platform: key,
                          }),
                        });
                      } catch {
                        // игнорируем
                      }
                    }}
                  >
                    <div className={`platform-icon ${config.className}`}>
                      {/* eslint-disable-next-line @next/next/no-img-element */}
                      <img
                        src={config.logo}
                        alt={config.name}
                        className="platform-logo"
                        onError={(e) => {
                          e.currentTarget.style.display = "none";
                          const icon =
                            e.currentTarget.nextElementSibling as HTMLElement | null;
                          if (icon) icon.style.display = "flex";
                        }}
                      />
                      <i
                        className={config.icon}
                        style={{ display: "none" }}
                      ></i>
                    </div>
                    <span className="platform-name">{config.name}</span>
                    <i className="fas fa-chevron-right"></i>
                  </a>
                );
              })}
            </div>
          </div>
          <footer>
            <p>
              Создано с <a href="/panel">CXRNER LINK</a>
            </p>
          </footer>
        </div>
      </body>
    </html>
  );
}

