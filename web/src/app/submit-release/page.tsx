"use client";

import { FormEvent, useState } from "react";

export default function SubmitReleasePage() {
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);
  const [type, setType] = useState<"сингл" | "альбом">("сингл");

  async function onSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSuccess(null);
    setLoading(true);
    const form = e.currentTarget;
    const fd = new FormData(form);
    const body = {
      type: fd.get("type") || type,
      name: (fd.get("name") as string)?.trim(),
      nick: (fd.get("nick") as string)?.trim(),
      fio: (fd.get("fio") as string)?.trim(),
      date: (fd.get("date") as string)?.trim(),
      version: (fd.get("version") as string)?.trim() || null,
      genre: (fd.get("genre") as string)?.trim(),
      link: (fd.get("link") as string)?.trim(),
      mat: (fd.get("mat") as string) || "Нет",
      promo: (fd.get("promo") as string)?.trim() || null,
      comment: (fd.get("comment") as string)?.trim() || null,
      tg: (fd.get("tg") as string)?.trim(),
      tracklist: (fd.get("tracklist") as string)?.trim() || null,
    };

    try {
      const res = await fetch("/api/submit-release", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify(body),
      });
      const data = await res.json();
      if (data.success) {
        setSuccess(data.message || "Релиз успешно отправлен на модерацию!");
        form.reset();
        setType("сингл");
      } else {
        setError(data.error || "Ошибка отправки");
      }
    } catch {
      setError("Ошибка соединения с сервером");
    } finally {
      setLoading(false);
    }
  }

  const inputCls = "w-full px-4 py-3 rounded-xl bg-[#0c0a14] border-2 border-[#9333ea]/20 text-[#f8fafc] focus:outline-none focus:border-[#9333ea]";
  const labelCls = "block text-[#a1a1aa] font-medium mb-2";

  return (
    <div className="min-h-screen bg-[#0c0a14] text-[#f8fafc] font-['Outfit',sans-serif]">
      <div className="top-bar h-1 bg-gradient-to-r from-[#9333ea] via-[#7e22ce] to-[#9333ea]" />
      <header className="sticky top-1 z-[999] bg-[#0c0a14]/98 backdrop-blur border-b border-[#9333ea]/20 px-4 py-3 rounded-b-xl mx-2 shadow-lg">
        <div className="max-w-[1400px] mx-auto flex items-center justify-between">
          <a href="/panel" className="flex items-center gap-3 text-inherit no-underline">
            <div className="w-10 h-10 rounded-lg bg-gradient-to-br from-[#9333ea] to-[#c084fc] flex items-center justify-center text-white"><i className="fas fa-link" /></div>
            <span className="text-xl font-bold bg-gradient-to-r from-[#c084fc] to-[#9333ea] bg-clip-text text-transparent">CXRNER LINK</span>
          </a>
          <nav className="flex items-center gap-3">
            <a href="/panel" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg hover:text-[#c084fc]">Панель</a>
            <a href="/cabinet" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg hover:text-[#c084fc]">Кабинет</a>
            <a href="/info" className="px-4 py-2 rounded-lg bg-gradient-to-r from-[#8a5cff] to-[#a855f7] text-white no-underline font-semibold">О лейбле</a>
            <a href="/donate" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg hover:text-[#c084fc]">Поддержать</a>
            <a href="/logout" className="px-4 py-2 rounded-lg border-2 border-[#9333ea]/40 text-[#c084fc] no-underline font-semibold">Выход</a>
          </nav>
        </div>
      </header>

      <main className="max-w-[800px] mx-auto px-4 py-6 pt-24">
        <div className="text-center mb-10">
          <h1 className="text-3xl font-bold bg-gradient-to-r from-[#c084fc] to-[#9333ea] bg-clip-text text-transparent mb-2">
            <i className="fas fa-paper-plane mr-2" /> Отправить релиз
          </h1>
          <a href="/panel" className="text-[#c084fc] no-underline inline-flex items-center gap-2 mt-2 hover:underline"><i className="fas fa-arrow-left" /> Вернуться в панель</a>
        </div>

        <div className="rounded-2xl p-8 bg-[#1a1625]/95 border border-[#9333ea]/20 backdrop-blur">
          {error && <div className="mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/30 text-red-400"><i className="fas fa-exclamation-circle mr-2" />{error}</div>}
          {success && <div className="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/30 text-green-400"><i className="fas fa-check-circle mr-2" />{success}</div>}

          <form onSubmit={onSubmit} className="space-y-6">
            <div>
              <label className={labelCls}>Тип релиза <span className="text-red-400">*</span></label>
              <div className="flex gap-6">
                <label className="flex items-center gap-2 cursor-pointer">
                  <input type="radio" name="type" value="сингл" checked={type === "сингл"} onChange={() => setType("сингл")} required />
                  <span>Сингл</span>
                </label>
                <label className="flex items-center gap-2 cursor-pointer">
                  <input type="radio" name="type" value="альбом" checked={type === "альбом"} onChange={() => setType("альбом")} required />
                  <span>Альбом</span>
                </label>
              </div>
            </div>

            <div>
              <label className={labelCls}>Название релиза <span className="text-red-400">*</span></label>
              <input name="name" type="text" required placeholder="Например: Tokyo Rain" className={inputCls} />
            </div>
            <div>
              <label className={labelCls}>Ник исполнителя(ей) <span className="text-red-400">*</span></label>
              <input name="nick" type="text" required placeholder="Например: MAKIZM" className={inputCls} />
            </div>
            <div>
              <label className={labelCls}>ФИО исполнителя(ей) <span className="text-red-400">*</span></label>
              <input name="fio" type="text" required placeholder="Например: Иванов Иван" className={inputCls} />
              <p className="text-[#71717a] text-sm mt-1">Для альбома: укажите через запятую</p>
            </div>
            <div>
              <label className={labelCls}>Дата релиза <span className="text-red-400">*</span></label>
              <input name="date" type="text" required placeholder="ДД.ММ.ГГГГ" pattern="\d{2}\.\d{2}\.\d{4}" className={inputCls} />
              <p className="text-[#71717a] text-sm mt-1">Минимум через 5 дней для сингла, 7 дней для альбома</p>
            </div>
            <div>
              <label className={labelCls}>Версия релиза</label>
              <input name="version" type="text" placeholder="Slowed, Speed Up. Если нет — напишите: -" className={inputCls} />
            </div>
            <div>
              <label className={labelCls}>Жанр релиза <span className="text-red-400">*</span></label>
              <input name="genre" type="text" required placeholder="Например: Phonk, Trap" className={inputCls} />
            </div>
            <div>
              <label className={labelCls}>Ссылка на файлы <span className="text-red-400">*</span></label>
              <input name="link" type="text" required placeholder="Yandex/Google Диск" className={inputCls} />
              <p className="text-[#71717a] text-sm mt-1">В архиве: WAV 16/24 бит, 44100 Гц, обложка 3000x3000 JPG</p>
            </div>
            <div>
              <label className={labelCls}>Есть ли ненормативная лексика? <span className="text-red-400">*</span></label>
              <div className="flex gap-6">
                <label className="flex items-center gap-2 cursor-pointer"><input type="radio" name="mat" value="Да" /> Да</label>
                <label className="flex items-center gap-2 cursor-pointer"><input type="radio" name="mat" value="Нет" defaultChecked /> Нет</label>
              </div>
            </div>
            {type === "альбом" && (
              <div>
                <label className={labelCls}>Трек-лист альбома</label>
                <textarea name="tracklist" rows={4} placeholder="1. Track 1&#10;2. Track 2" className={inputCls} />
              </div>
            )}
            <div>
              <label className={labelCls}>Промо текст (необязательно)</label>
              <textarea name="promo" rows={3} placeholder="Краткое описание релиза" className={inputCls} />
            </div>
            <div>
              <label className={labelCls}>Комментарий для модератора (необязательно)</label>
              <textarea name="comment" rows={2} placeholder="Дополнительная информация" className={inputCls} />
            </div>
            <div>
              <label className={labelCls}>Ваш Telegram для связи <span className="text-red-400">*</span></label>
              <input name="tg" type="text" required placeholder="@username" className={inputCls} />
            </div>
            <button type="submit" disabled={loading} className="w-full py-4 rounded-xl bg-gradient-to-r from-[#9333ea] to-[#7e22ce] text-white font-semibold text-lg disabled:opacity-70">
              {loading ? <><i className="fas fa-spinner fa-spin mr-2" />Отправка...</> : <><i className="fas fa-paper-plane mr-2" />Отправить на модерацию</>}
            </button>
          </form>
        </div>
      </main>
    </div>
  );
}
