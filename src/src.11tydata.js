// © ok-digital UG (haftungsbeschränkt)
// Anrede-Umschalter: Seiten mit `sie: true` werden zweimal gebaut –
// /pfad/ (norddeutsch, Du) und /sie/pfad/ (Sie). Den Pfad legt `path:` fest.
// Seiten mit eigenem `permalink:` bleiben einfach (nur Du).
export default {
  tone: "du",
  pagination: {
    data: "toneList",
    size: 1,
    alias: "tone",
    before: (items, data) => (data.sie ? items : items.slice(0, 1)),
  },
  permalink: "{% if tone == 'sie' %}/sie{% endif %}{{ path or '/' }}",
};
