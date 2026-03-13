export default function InfoPage() {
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
            <a href="/donate" className="px-4 py-2 text-[#a1a1aa] no-underline rounded-lg hover:text-[#c084fc]">Поддержать</a>
            <a href="/logout" className="px-4 py-2 rounded-lg border-2 border-[#9333ea]/40 text-[#c084fc] no-underline font-semibold">Выход</a>
          </nav>
        </div>
      </header>

      <main className="max-w-[900px] mx-auto px-4 py-6 pt-24">
        <div className="rounded-2xl p-8 mb-6 bg-[#1a1625]/95 border border-[#9333ea]/30 backdrop-blur">
          <h1 className="text-2xl font-bold bg-gradient-to-r from-[#c084fc] to-[#9333ea] bg-clip-text text-transparent mb-4">
            <i className="fas fa-music mr-2" /> CXRNER MUSIC
          </h1>
          <p className="text-[#a1a1aa] leading-relaxed mb-4">
            CXRNER MUSIC — независимый музыкальный лейбл, работающий в сфере цифровой дистрибуции и продвижения музыкальных релизов. Лейбл специализируется на современных андеграунд-жанрах и сотрудничает с независимыми артистами.
          </p>
          <p className="text-[#a1a1aa] leading-relaxed">
            Основная деятельность: дистрибуция на стриминговые сервисы, организация релизного процесса, расчёт и выплата роялти артистам. Жанровая направленность: Phonk, Drift Phonk, Brazilian Phonk, Rap, Experimental, Underground. Стандартная модель: 70% — артисту, 30% — лейблу. Официальная коммуникация — Telegram.
          </p>
        </div>
      </main>
    </div>
  );
}
