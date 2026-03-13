/* eslint-disable @next/next/no-sync-scripts */
"use client";

import { useEffect, useState } from "react";

type ReleaseItem = {
  id: number;
  name: string;
  type: string;
  nick: string;
  genre: string;
  date: string;
  status: string;
  username: string;
};

export default function PanelPage() {
  const [releases, setReleases] = useState<ReleaseItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [isAdmin, setIsAdmin] = useState(false);

  useEffect(() => {
    fetch("/api/me", { credentials: "include" })
      .then((r) => r.json())
      .then((d) => d.loggedIn && d.isAdmin && setIsAdmin(true));
  }, []);

  useEffect(() => {
    fetch("/api/releases/latest?limit=20")
      .then((res) => res.json())
      .then((data) => {
        if (data.success && Array.isArray(data.releases)) {
          setReleases(data.releases);
        }
      })
      .finally(() => setLoading(false));
  }, []);

  return (
    <html lang="ru">
      <head>
        <meta charSet="UTF-8" />
        <meta
          name="viewport"
          content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes"
        />
        <title>CXRNER LINK — Генератор мульти-ссылок</title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js" />
        <script src="/colorbends.js" />
        <script src="/masonry-stagger.js" />
      </head>
      <body>
        <div className="top-bar"></div>
        <header className="modern-header">
          <div className="modern-header-content">
            <a href="/panel" className="logo-section">
              <div className="logo-icon">
                <i className="fas fa-link"></i>
              </div>
              <span className="logo-text">CXRNER LINK</span>
            </a>
            <nav className="nav-menu">
              <a
                href="/submit-release"
                className="btn-submit-release"
                style={{ textDecoration: "none", position: "relative", zIndex: 10 }}
              >
                <span className="btn-submit-icon">
                  <i className="fas fa-paper-plane"></i>
                </span>
                <span className="btn-submit-text">Отправить релиз</span>
                <span className="btn-submit-shine"></span>
              </a>
              <a
                href="/donate"
                className="btn-donate"
                style={{ textDecoration: "none", position: "relative", zIndex: 10 }}
              >
                <i className="fas fa-heart"></i> Поддержать
              </a>
              <a href="/cabinet" className="nav-btn-secondary">
                <i className="fas fa-user-circle"></i> Кабинет
              </a>
              {isAdmin && (
                <a href="/admin" className="nav-btn-secondary">
                  <i className="fas fa-shield-alt"></i> Админ
                </a>
              )}
              <a href="/logout" className="nav-btn-secondary">
                <i className="fas fa-sign-out-alt"></i> Выход
              </a>
            </nav>
          </div>
        </header>
        <div className="color-bends-container" id="colorBendsBg"></div>
        <div className="app-container">
          <div
            style={{
              textAlign: "center",
              marginBottom: 30,
              animation: "fadeInUp 0.8s ease-out",
            }}
          >
            <p
              className="subtitle"
              style={{ fontSize: "1.1rem", color: "var(--text-muted)" }}
            >
              Создавай красивые мульти-ссылки для своих релизов
            </p>
          </div>

          <div className="news-section">
            <h2>
              <i className="fas fa-newspaper"></i> Последние релизы на модерации
            </h2>
            <div className="news-feed" id="newsFeed">
              <div className="news-track" id="newsTrack">
                {loading && (
                  <div
                    style={{
                      textAlign: "center",
                      color: "#a1a1aa",
                      padding: 40,
                    }}
                  >
                    Загрузка...
                  </div>
                )}
                {!loading && releases.length === 0 && (
                  <div
                    style={{
                      textAlign: "center",
                      color: "#a1a1aa",
                      padding: 40,
                    }}
                  >
                    Пока нет релизов на модерации
                  </div>
                )}
                {!loading &&
                  releases.length > 0 &&
                  [...releases, ...releases].map((release, idx) => {
                    const statusTexts: Record<string, string> = {
                      pending: "⏳ На модерации",
                      approved: "✅ Одобрено",
                      rejected: "❌ Отклонено",
                      published: "📢 Опубликовано",
                    };
                    return (
                      <div key={`${release.id}-${idx}`} className="news-card">
                        <div className="news-card-title">{release.name}</div>
                        <div className="news-card-info">
                          <i className="fas fa-music"></i> {release.type}
                        </div>
                        <div className="news-card-info">
                          <i className="fas fa-user"></i> {release.nick}
                        </div>
                        <div className="news-card-info">
                          <i className="fas fa-calendar"></i> {release.date}
                        </div>
                        <div className="news-card-info">
                          <i className="fas fa-tag"></i> {release.genre}
                        </div>
                        <span
                          className={`news-card-status status-${release.status}`}
                        >
                          {statusTexts[release.status] || release.status}
                        </span>
                      </div>
                    );
                  })}
              </div>
            </div>
          </div>
        </div>
      </body>
    </html>
  );
}

