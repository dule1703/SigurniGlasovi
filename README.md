Sigurni glasovi – README

Interna web aplikacija za evidentiranje glasača koji su sigurno opredeljeni za određenu političku stranku/partiju. Sistem služi kao orijentir popularnosti u predizbornom procesu i omogućava unos i pregled podataka kroz tri nivoa pristupa.

Ključne funkcionalnosti

Evidencija okruga, povereništava (opština) i poverenika.

Unos glasača sa validacijama i pretragom.

Trodimenzioni pristup (Admin / Okružni / Opštinski) sa finim ovlašćenjima.

Automatski email poverenicima sa korisničkim imenom i linkom za postavljanje šifre.

Jednostavna navigacija kroz glavne module (okrug, povereništva, poverenici, glasači, izveštaji – implementirati po potrebi).

Nivoi pristupa i dozvole
1) Admin

Puna administracija.

Kreira Okrug i njegova Povereništva.

Kreira sve nivoe poverenika (okružne i opštinske).

Može unositi glasače za bilo koji okrug i povereništvo.

Menja/briše okruge, povereňištva i poverenike.

2) Okružni poverenik

Kreira ga Admin.

Može unositi opštinske poverenike u okviru svog okruga.

Može unositi glasače samo u okviru svog okruga.

Nema ovlašćenja za kreiranje/izmenu/brisanje okruga.

3) Opštinski poverenik

Kreira ga Okružni poverenik ili Admin.

Može unositi glasače isključivo za svoju opštinu.

Nema administrativna ovlašćenja nad okruzima/povereništvima.

Onboarding poverenika: nakon kreiranja korisnika, sistem šalje email sa korisničkim imenom i linkom za reset/postavljanje šifre.