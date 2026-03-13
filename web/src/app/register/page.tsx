/* eslint-disable @next/next/no-sync-scripts */
"use client";

import { FormEvent, useState } from "react";
import { useRouter } from "next/navigation";

export default function RegisterPage() {
  const router = useRouter();
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSuccess(null);
    setLoading(true);
    const form = e.currentTarget;
    const formData = new FormData(form);
    const username = String(formData.get("username") ?? "");
    const email = String(formData.get("email") ?? "");
    const password = String(formData.get("password") ?? "");
    const confirm_password = String(formData.get("confirm_password") ?? "");

    try {
      const res = await fetch("/api/register", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          username,
          email,
          password,
          confirm_password,
        }),
      });
      const data = await res.json();
      if (!data.success) {
        setError(data.error || "Ошибка регистрации");
        return;
      }
      setSuccess(data.message || "Регистрация успешна!");
      setTimeout(() => router.push("/login"), 1500);
    } catch {
      setError("Ошибка при регистрации");
    } finally {
      setLoading(false);
    }
  }

  return (
    <html lang="ru">
      <head>
        <meta charSet="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Регистрация - CXRNER LINK</title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js" />
        <script src="/colorbends.js" />
        <script src="/masonry-stagger.js" />
      </head>
      <body>
        <div className="color-bends-container" id="colorBendsBg" />
        <div
          className="auth-container"
          style={{ position: "relative", zIndex: 1 }}
        >
          <h1>
            <i className="fas fa-user-plus" /> Регистрация
          </h1>
          {error && <div className="error">{error}</div>}
          {success && <div className="success">{success}</div>}
          <form onSubmit={handleSubmit}>
            <div className="form-group">
              <label>Имя пользователя</label>
              <input type="text" name="username" required />
            </div>
            <div className="form-group">
              <label>Email</label>
              <input type="email" name="email" required />
            </div>
            <div className="form-group">
              <label>Пароль</label>
              <input type="password" name="password" required />
            </div>
            <div className="form-group">
              <label>Подтвердите пароль</label>
              <input type="password" name="confirm_password" required />
            </div>
            <button type="submit" className="btn" disabled={loading}>
              {loading ? "Регистрация..." : "Зарегистрироваться"}
            </button>
          </form>
          <div className="login-link">
            Уже есть аккаунт? <a href="/login">Войти</a>
          </div>
        </div>
        <script
          dangerouslySetInnerHTML={{
            __html: `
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

