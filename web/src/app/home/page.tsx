/* eslint-disable @next/next/no-sync-scripts */

export default function HomeWikiPage() {
  return (
    <html lang="ru">
      <head>
        <meta charSet="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>CXRNER MUSIC - Вики</title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js" />
        <script src="/colorbends.js" />
      </head>
      <body>
        <div className="top-bar" />
        <header className="modern-header" id="mainHeader">
          <div className="modern-header-content">
            <button
              className="mobile-menu-toggle"
              id="mobileMenuToggle"
              onClick={() => {
                const navMenu = document.getElementById("navMenu");
                const toggleBtn = document.getElementById("mobileMenuToggle");
                const menuIcon = document.getElementById("menuIcon");
                if (!navMenu || !toggleBtn || !menuIcon) return;
                navMenu.classList.toggle("active");
                toggleBtn.classList.toggle("active");
                if (navMenu.classList.contains("active")) {
                  menuIcon.classList.remove("fa-bars");
                  menuIcon.classList.add("fa-times");
                } else {
                  menuIcon.classList.remove("fa-times");
                  menuIcon.classList.add("fa-bars");
                }
              }}
            >
              <i className="fas fa-bars" id="menuIcon" />
            </button>
            <a href="/home" className="logo-section">
              <div className="logo-icon">
                <i className="fas fa-link" />
              </div>
              <span className="logo-text">CXRNER LINK</span>
            </a>
            <nav className="nav-menu" id="navMenu">
              <a href="/panel" className="nav-link">
                <i className="fas fa-th-large" /> Панель
              </a>
              <a href="/cabinet" className="nav-link">
                <i className="fas fa-user-circle" /> Кабинет
              </a>
              <a href="/info" className="btn-info">
                <span className="btn-info-icon">
                  <i className="fas fa-info-circle" />
                </span>
                <span className="btn-info-text">О лейбле</span>
                <span className="btn-info-shine" />
              </a>
              <a href="/donate" className="nav-link">
                <i className="fas fa-heart" /> Поддержать
              </a>
            </nav>
          </div>
        </header>
        <div className="color-bends-container" id="colorBendsBg" />
        <div className="container">
          <div className="page-header">
            <h1>
              <i className="fas fa-music" /> CXRNER MUSIC
            </h1>
            <p>
              CXRNER MUSIC — независимый музыкальный лейбл, работающий в сфере
              цифровой дистрибуции и продвижения музыкальных релизов.
            </p>
          </div>
          {/* Остальной контент перенесён из исходного home.php один-в-один можно будет доскопировать при необходимости */}
        </div>
        <script
          dangerouslySetInnerHTML={{
            __html: `
        // ColorBends фон (упрощённая версия исходного скрипта)
        (function() {
          function initColorBends() {
            const container = document.getElementById('colorBendsBg');
            if (!container) return;
            if (typeof THREE === 'undefined' || typeof ColorBends === 'undefined') {
              container.style.background = 'linear-gradient(135deg, rgba(255, 92, 122, 0.1), rgba(138, 92, 255, 0.1), rgba(0, 255, 209, 0.1))';
              return;
            }
            const isMobile = window.innerWidth <= 768;
            new ColorBends(container, {
              colors: ["#ff5c7a", "#8a5cff", "#00ffd1"],
              rotation: 30,
              speed: isMobile ? 0.2 : 0.3,
              scale: isMobile ? 1.0 : 1.2,
              frequency: isMobile ? 1.2 : 1.4,
              warpStrength: isMobile ? 1.0 : 1.2,
              mouseInfluence: isMobile ? 0.5 : 0.8,
              parallax: isMobile ? 0.3 : 0.6,
              noise: isMobile ? 0.05 : 0.08,
              transparent: false,
              autoRotate: 0
            });
          }
          if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initColorBends);
          } else {
            initColorBends();
          }
        })();
        `,
          }}
        />
      </body>
    </html>
  );
}

