/*!
 * ok-digital.net – Skripte
 * © ok-digital UG (haftungsbeschränkt). Alle Rechte vorbehalten.
 */
(() => {
  // Hinweisleiste schließen (es wird nichts gespeichert)
  const notice = document.getElementById("notice");
  notice?.querySelector("[data-close-notice]")?.addEventListener("click", () => { notice.hidden = true; });

  // Anrede merken (Moin | Guten Tag) – nur im Browser, kein Cookie
  document.querySelectorAll("[data-anrede-set]").forEach((a) =>
    a.addEventListener("click", () => { try { localStorage.setItem("ok-anrede", a.dataset.anredeSet); } catch (e) {} })
  );

  // Hamburger-Menü
  const menuBtn = document.querySelector("[data-menu-btn]");
  const menu = document.getElementById("hauptmenue");
  if (menuBtn && menu) {
    const setOpen = (open, focusBtn) => {
      menu.classList.toggle("is-open", open);
      menuBtn.setAttribute("aria-expanded", String(open));
      menuBtn.setAttribute("aria-label", open ? "Menü schließen" : "Menü öffnen");
      if (open) menu.querySelector("a")?.focus();
      else if (focusBtn) menuBtn.focus();
    };
    menuBtn.addEventListener("click", () => setOpen(menuBtn.getAttribute("aria-expanded") !== "true"));
    menu.addEventListener("click", (e) => { if (e.target.closest("a")) setOpen(false); });
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape" && menu.classList.contains("is-open")) setOpen(false, true);
    });
    document.addEventListener("click", (e) => {
      if (menu.classList.contains("is-open") && !menu.contains(e.target) && !menuBtn.contains(e.target)) setOpen(false);
    });
    // Fokus verlässt das Menü per Tab → schließen
    menu.addEventListener("focusout", (e) => {
      if (menu.classList.contains("is-open") && e.relatedTarget && !menu.contains(e.relatedTarget) && e.relatedTarget !== menuBtn) setOpen(false);
    });
  }

  // Nach-oben-Button: erscheint nach etwas Scrollen
  const toTop = document.querySelector("[data-to-top]");
  if (toTop) {
    const toggle = () => { toTop.hidden = window.scrollY < 600; };
    window.addEventListener("scroll", toggle, { passive: true }); toggle();
    toTop.addEventListener("click", (e) => {
      e.preventDefault();
      const smooth = !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      window.scrollTo({ top: 0, behavior: smooth ? "smooth" : "auto" });
      document.getElementById("inhalt")?.focus({ preventScroll: true });
    });
  }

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
      const box = btn.closest("[data-game]");
      const gw = Number(box.dataset.gameW) || 650, gh = Number(box.dataset.gameH) || 550;
      const frame = document.createElement("iframe");
      frame.src = btn.dataset.gameSrc;
      frame.width = gw; frame.height = gh;
      // Spiel in Originalgröße laden und bei schmalen Fenstern verkleinern
      const fit = () => { frame.style.transform = "scale(" + Math.min(1, box.clientWidth / gw) + ")"; };
      fit(); new ResizeObserver(fit).observe(box);
      frame.title = (btn.dataset.gameTitle || "Spiel") + " – Spiel";
      frame.allow = "fullscreen; autoplay";
      frame.loading = "eager";
      btn.replaceWith(frame);
      frame.focus();
    });
  });
  // Formulare: Startzeit mitschicken (einfacher Spam-Schutz, siehe formular/senden.php)
  document.querySelectorAll('form[action^="/formular/"]').forEach((form) => {
    const ts = document.createElement("input");
    ts.type = "hidden"; ts.name = "ts"; ts.value = String(Date.now());
    form.append(ts);
    // Betreff aus der Adresse übernehmen, z. B. /kontakt/?betreff=Demo%20ok-time
    const betreff = new URLSearchParams(location.search).get("betreff");
    const feld = form.querySelector('[name="betreff"], [name="thema"]');
    if (betreff && feld && !feld.value) feld.value = betreff.slice(0, 120);
  });
})();
