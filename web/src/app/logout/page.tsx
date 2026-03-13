"use client";

import { useEffect } from "react";

export default function LogoutPage() {
  useEffect(() => {
    fetch("/api/logout", { method: "POST", credentials: "include" }).then(() => {
      window.location.href = "/login";
    });
  }, []);
  return (
    <div className="min-h-screen bg-[#0c0a14] flex items-center justify-center text-[#a1a1aa]">
      <p>Выход...</p>
    </div>
  );
}
