"use client";

import { useEffect, useState } from "react";

type SubmittedRelease = {
  id: number;
  name: string;
  type: string;
  nick: string;
  date: string;
  status: string;
  created_at: string;
  reject_reason?: string | null;
  moderator_comment?: string | null;
};

const statusTexts: Record<string, string> = {
  pending: "⏳ Ожидает",
  approved: "✅ Одобрено",
  rejected: "❌ Отклонено",
  published: "📢 Опубликовано",
};

export default function CabinetPage() {
  const [releases, setReleases] = useState<SubmittedRelease[]>([]);
  const [loading, setLoading] = useState(true);
  const [pwMessage, setPwMessage] = useState<{ type: "ok" | "err"; text: string } | null>(null);
  const [pwLoading, setPwLoading] = useState(false);

  useEffect(() => {
    fetch("/api/cabinet/submitted", { credentials: "include" })
      .then((r) => r.json())
      .then((d) => {
        if (d.success && Array.isArray(d.releases)) setReleases(d.releases);
      })
      .finally(() => setLoading(false));
  }, []);

  const stats = {
    total: releases.length,
    pending: releases.filter((r) => r.status === "pending").length,
    approved: releases.filter((r) => r.status === "approved").length,
    rejected: releases.filter((r) => r.status === "rejected").length,
    published: releases.filter((r) => r.status === "published").length,
  };

  async function onSubmitPassword(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setPwMessage(null);
    const form = e.currentTarget;
    const cur = (form.querySelector('[name="currentPassword"]') as HTMLInputElement).value;
    const newP = (form.querySelector('[name="newPassword"]') as HTMLInputElement).value;
    const conf = (form.querySelector('[name="confirmPassword"]') as HTMLInputElement).value;
    if (newP !== conf) {
      setPwMessage({ type: "err", text: "Новые пароли не совпадают" });
      return;
    }
    if (newP.length < 6) {
      setPwMessage({ type: "err", text: "Пароль должен быть не менее 6 символов" });
      return;
    }
    setPwLoading(true);
    try {
      const res = await fetch("/api/change-password", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({ current_password: cur, new_password: newP }),
      });
      const data = await res.json();
      if (data.success) {
        setPwMessage({ type: "ok", text: data.message || "Пароль успешно изменен" });
        form.reset();
      } else {
        setPwMessage({ type: "err", text: data.error || "Ошибка" });
      }
    } catch {
      setPwMessage({ type: "err", text: "Ошибка соединения с сервером" });
    } finally {
      setPwLoading(false);
    }
  }

  return (
    <div className="min-h-screen bg-[#0c0a14] text-[#f8fafc] font-['Outfit',sans-serif]">
      <div className="top-bar h-1 bg-gradient-to-r from-[#9333ea] via-[#7e22ce] to-[#9333ea]" />
      <header className="sticky top-1 z-[999] bg-[#0c0a14]/98 backdrop-blur border-b border-[#9333ea]/20 px-4 py-3 rounded-b-xl mx-2 shadow-lg">
        <div className="max-w-[1400px] mx-auto flex items-center justify-between">
          <a href="/panel" className="flex items-center gap-3 text-inherit no-underline">
            <div className="w-10 h-10 rounded-lg bg-gradient-to-br from-[#9333ea] to-[#c084fc] flex items-center justify-center text-white text-xl shadow-lg">
              <i className="fas fa-link" />
            </div>
            <span className="text-xl font-bold bg-gradient-to-r from-[#c084fc] to-[#9333ea] bg-clip-text text-transparent">CXRNER LINK</span>
          </a>
          <nav className="flex items-center gap-3">
            <a href="/panel" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg hover:text-[#c084fc]">Панель</a>
            <a href="/submit-release" className="px-4 py-2 rounded-lg bg-gradient-to-r from-[#ff5c7a] to-[#ff8a9f] text-white no-underline font-semibold">Отправить релиз</a>
            <a href="/info" className="px-4 py-2 rounded-lg bg-gradient-to-r from-[#8a5cff] to-[#a855f7] text-white no-underline font-semibold">О лейбле</a>
            <a href="/donate" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg hover:text-[#c084fc]">Поддержать</a>
            <a href="/logout" className="px-4 py-2 rounded-lg border-2 border-[#9333ea]/40 text-[#c084fc] no-underline font-semibold">Выход</a>
          </nav>
        </div>
      </header>

      <main className="max-w-[1400px] mx-auto px-4 py-6 pt-24">
        <div className="text-center mb-10">
          <h1 className="text-3xl font-extrabold bg-gradient-to-r from-[#c084fc] to-[#9333ea] bg-clip-text text-transparent flex items-center justify-center gap-3 mb-2">
            <i className="fas fa-user-circle" /> Личный кабинет
          </h1>
          <div className="flex gap-4 justify-center mt-5">
            <a href="/submit-release" className="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-[#9333ea] to-[#7e22ce] text-white no-underline font-semibold">
              <i className="fas fa-paper-plane" /> Отправить релиз
            </a>
          </div>
        </div>

        <div className="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
          {[
            { v: stats.total, l: "Всего релизов", c: "#c084fc" },
            { v: stats.pending, l: "На модерации", c: "#ffc107" },
            { v: stats.approved, l: "Одобрено", c: "#4caf50" },
            { v: stats.rejected, l: "Отклонено", c: "#f44336" },
            { v: stats.published, l: "Опубликовано", c: "#2196f3" },
          ].map(({ v, l, c }) => (
            <div key={l} className="rounded-2xl p-6 bg-[#1a1625]/95 border border-[#9333ea]/20 text-center backdrop-blur">
              <div className="text-3xl font-bold mb-1" style={{ color: c }}>{v}</div>
              <div className="text-sm text-[#a1a1aa]">{l}</div>
            </div>
          ))}
        </div>

        <div className="rounded-2xl p-6 mb-8 bg-[#1a1625]/95 border border-[#9333ea]/20">
          <h2 className="text-[#c084fc] text-xl font-semibold mb-4 flex items-center gap-2">
            <i className="fas fa-key" /> Изменить пароль
          </h2>
          <form onSubmit={onSubmitPassword} className="flex flex-col gap-4 max-w-md">
            <div>
              <label className="block text-[#a1a1aa] text-sm mb-1">Текущий пароль</label>
              <input name="currentPassword" type="password" required className="w-full px-3 py-2 rounded-lg bg-[#0c0a14] border border-[#9333ea]/20 text-[#f8fafc]" />
            </div>
            <div>
              <label className="block text-[#a1a1aa] text-sm mb-1">Новый пароль (мин. 6 символов)</label>
              <input name="newPassword" type="password" required minLength={6} className="w-full px-3 py-2 rounded-lg bg-[#0c0a14] border border-[#9333ea]/20 text-[#f8fafc]" />
            </div>
            <div>
              <label className="block text-[#a1a1aa] text-sm mb-1">Подтвердите новый пароль</label>
              <input name="confirmPassword" type="password" required minLength={6} className="w-full px-3 py-2 rounded-lg bg-[#0c0a14] border border-[#9333ea]/20 text-[#f8fafc]" />
            </div>
            <button type="submit" disabled={pwLoading} className="px-6 py-3 rounded-lg bg-gradient-to-r from-[#9333ea] to-[#7e22ce] text-white font-semibold disabled:opacity-70">
              {pwLoading ? "Сохранение..." : "Изменить пароль"}
            </button>
            {pwMessage && (
              <div className={`p-3 rounded-lg ${pwMessage.type === "ok" ? "bg-green-500/10 text-green-400 border border-green-500/30" : "bg-red-500/10 text-red-400 border border-red-500/30"}`}>
                {pwMessage.text}
              </div>
            )}
          </form>
        </div>

        <div className="rounded-2xl p-6 bg-[#1a1625]/95 border border-[#9333ea]/30">
          <h2 className="text-[#c084fc] text-xl font-semibold mb-6 flex items-center gap-2">
            <i className="fas fa-list" /> Мои отправленные релизы
          </h2>
          {loading && <p className="text-[#a1a1aa]">Загрузка...</p>}
          {!loading && releases.length === 0 && (
            <div className="text-center py-12 text-[#a1a1aa]">
              <i className="fas fa-inbox text-5xl opacity-30 mb-4 block" />
              <h3>У вас пока нет отправленных релизов</h3>
              <p className="mt-2">Отправьте свой первый релиз на модерацию!</p>
              <a href="/submit-release" className="inline-flex items-center gap-2 mt-6 px-6 py-3 rounded-xl bg-gradient-to-r from-[#9333ea] to-[#7e22ce] text-white no-underline font-semibold">
                <i className="fas fa-paper-plane" /> Отправить релиз
              </a>
            </div>
          )}
          {!loading && releases.length > 0 && (
            <div className="grid gap-4 grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
              {releases.map((r) => (
                <div key={r.id} className="rounded-xl p-5 bg-[#0c0a14]/60 border border-[#9333ea]/20 hover:border-[#9333ea]/40 transition">
                  <div className="flex justify-between items-start mb-3">
                    <div>
                      <div className="font-semibold text-[#f8fafc]">{r.name}</div>
                      <div className="text-sm text-[#a1a1aa]"><i className="fas fa-music mr-1" />{r.type} • <i className="fas fa-calendar mr-1" />{r.date}</div>
                    </div>
                    <span className={`px-3 py-1 rounded-full text-xs font-semibold ${
                      r.status === "pending" ? "bg-amber-500/20 text-amber-400" :
                      r.status === "approved" ? "bg-green-500/20 text-green-400" :
                      r.status === "rejected" ? "bg-red-500/20 text-red-400" :
                      "bg-blue-500/20 text-blue-400"
                    }`}>
                      {statusTexts[r.status] ?? r.status}
                    </span>
                  </div>
                  <div className="grid grid-cols-2 gap-2 text-sm pt-3 border-t border-[#9333ea]/10">
                    <div><span className="text-[#71717a]">Артист</span><br /><span className="text-[#f8fafc]">{r.nick}</span></div>
                    <div><span className="text-[#71717a]">Дата отправки</span><br /><span className="text-[#f8fafc]">{new Date(r.created_at).toLocaleString("ru-RU")}</span></div>
                  </div>
                  {r.status === "rejected" && r.reject_reason && (
                    <div className="mt-3 text-sm"><span className="text-[#71717a]">Причина отклонения:</span> <span className="text-red-400">{r.reject_reason}</span></div>
                  )}
                  {r.moderator_comment && (
                    <div className="mt-2 text-sm"><span className="text-[#71717a]">Комментарий модератора:</span> <span className="text-[#f8fafc]">{r.moderator_comment}</span></div>
                  )}
                </div>
              ))}
            </div>
          )}
        </div>
      </main>
    </div>
  );
}
