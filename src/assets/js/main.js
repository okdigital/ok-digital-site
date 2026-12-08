/*!
 * ok-digital.net – Skripte
 * © ok-digital UG (haftungsbeschränkt). Alle Rechte vorbehalten.
 */
(() => {
  // Hinweisleiste schließen (es wird nichts gespeichert)
  const notice = document.getElementById("notice");
  notice?.querySelector("[data-close-notice]")?.addEventListener("click", () => { notice.hidden = true; });

  // Galerien: Vor/Zurück-Buttons
  document.querySelectorAll("[data-gallery]").forEach((gallery) => {
    const track = gallery.querySelector(".gallery__track");
    if (!track) return;
    const step = (dir) => track.scrollBy({ left: dir * Math.max(240, track.clientWidth * 0.8), behavior: "smooth" });
    gallery.querySelector("[data-gallery-prev]")?.addEventListener("click", () => step(-1));
    gallery.querySelector("[data-gallery-next]")?.addEventListener("click", () => step(1));
  });
  // Spielfenster: Unity-Spiel erst nach Klick laden
  document.querySelectorAll("[data-game-src]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const frame = document.createElement("iframe");
      frame.src = btn.dataset.gameSrc;
      frame.title = (btn.dataset.gameTitle || "Spiel") + " – Spiel";
      frame.allow = "fullscreen; autoplay";
      frame.loading = "eager";
      btn.replaceWith(frame);
      frame.focus();
    });
  });
})();
