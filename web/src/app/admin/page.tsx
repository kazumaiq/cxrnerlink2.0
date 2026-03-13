"use client";

import { useEffect, useState } from "react";

export default function AdminPage() {
  const [me, setMe] = useState<{ loggedIn: boolean; isAdmin?: boolean } | null>(null);

  useEffect(() => {
    fetch("/api/me", { credentials: "include" })
      .then((r) => r.json())
      .then(setMe);
  }, []);

  if (me === null) return <div className="min-h-screen bg-[#0c0a14] flex items-center justify-center text-[#a1a1aa]">Загрузка...</div>;
  if (!me.loggedIn) {
    if (typeof window !== "undefined") window.location.href = "/login";
    return null;
  }
  if (!me.isAdmin) {
    return (
      <div className="min-h-screen bg-[#0c0a14] flex items-center justify-center text-red-400">
        <p>Доступ запрещён</p>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#0c0a14] text-[#f8fafc] font-['Outfit',sans-serif]">
      <div className="top-bar h-1 bg-gradient-to-r from-[#9333ea] via-[#7e22ce] to-[#9333ea]" />
      <header className="sticky top-1 z-[999] bg-[#0c0a14]/98 backdrop-blur border-b border-[#9333ea]/20 px-4 py-3 rounded-b-xl mx-2">
        <div className="max-w-[1400px] mx-auto flex items-center justify-between">
          <a href="/panel" className="flex items-center gap-3 text-inherit no-underline">
            <div className="w-10 h-10 rounded-lg bg-gradient-to-br from-[#9333ea] to-[#c084fc] flex items-center justify-center text-white"><i className="fas fa-link" /></div>
            <span className="text-xl font-bold bg-gradient-to-r from-[#c084fc] to-[#9333ea] bg-clip-text text-transparent">CXRNER LINK</span>
          </a>
          <nav className="flex items-center gap-3">
            <a href="/panel" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg">Панель</a>
            <a href="/cabinet" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg">Кабинет</a>
            <a href="/logout" className="px-4 py-2 rounded-lg border-2 border-[#9333ea]/40 text-[#c084fc] no-underline font-semibold">Выход</a>
          </nav>
        </div>
      </header>
      <main className="max-w-[1400px] mx-auto px-4 py-6 pt-24">
        <h1 className="text-2xl font-bold text-[#c084fc] mb-6"><i className="fas fa-shield-alt mr-2" />Админ-панель</h1>
        <p className="text-[#a1a1aa]">Модерация релизов и управление выполняются через прежние PHP-скрипты или будут перенесены сюда позже.</p>
      </main>
    </div>
  );
}
