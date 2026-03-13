export default function DonatePage() {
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
            <a href="/logout" className="px-4 py-2 rounded-lg border-2 border-[#9333ea]/40 text-[#c084fc] no-underline font-semibold">Выход</a>
          </nav>
        </div>
      </header>

      <main className="max-w-[900px] mx-auto px-4 py-6 pt-24">
        <div className="text-center mb-12">
          <h1 className="text-3xl font-bold text-[#c084fc] mb-4"><i className="fas fa-heart mr-2" /> Поддержать проект</h1>
          <p className="text-[#a1a1aa] text-lg">CXRNER MUSIC — независимый лейбл. Ваша поддержка помогает развивать платформу и артистов.</p>
        </div>
        <div className="rounded-2xl p-8 bg-[#1a1625]/95 border border-[#9333ea]/30 backdrop-blur">
          <h2 className="text-xl font-semibold text-[#c084fc] mb-4">Способы поддержки</h2>
          <p className="text-[#a1a1aa] mb-6">Реквизиты для добровольных переводов можно уточнить в официальном Telegram-канале лейбла или у администрации.</p>
          <p className="text-[#a1a1aa]">Спасибо, что вы с нами.</p>
        </div>
      </main>
    </div>
  );
}
