# Mitmatch (vielbunt e.V.)

Mitmatch ist eine einzige, in sich geschlossene HTML-Datei (kein externes CSS, kein externes JS, alles
inline). Im Grunde eine Swipe-App im Tinder-Stil, nur halt für die ehrenamtlichen Aufgaben bei vielbunt.

Dazu kommt noch das kleine PHP-Skript `mitmatch-mail.php`, das die Kontaktanfragen verschickt. Mehr dazu
weiter unten im Abschnitt zum Kontaktformular.

## Woher die Daten kommen

Die App holt sich ihre Daten beim Start per fetch aus diesem Google-Sheets-CSV-Export. Der ist öffentlich,
man braucht also keinen Login:
https://docs.google.com/spreadsheets/d/1oJRHqbQJmwgTT4_zT-ZI87enM7bg99zCPqt8ngh-ASU/export?format=csv&gid=0

In der ersten Zeile vom CSV stehen die Spaltenüberschriften, danach komen dann die eigentlichen Einträge:

- Bild-URL: direkte URL zu einem Bild im Hochformat
- Aufgabentitel: kurzer Name der Aufgabe
- Arbeitsgruppe: die zugehörige AG oder der Bereich
- Aufgabenbeschreibung: so 1 bis 3 Sätze
- Ansprechperson: eine Mailadresse
- Prio?: meistens leer. Die Zahl da drin ist die Wunschposition. 1 heisst ganz vorne, 2 die zweite Stelle,
  3 die dritte und so weiter, nach oben offen. Es gibt also keine feste Höchstzahl.

Das CSV muss sauber geparst werden, also auch mit dem ganzen Anführungszeichen-Gedöns. Daten werden einmal
beim Start geladen, dann wird die Reihenfolge zufällig gemischt (shuffle) und danach gehts Karte für Karte.

Die Prio-Spalte hängt sich danach noch über das Mischen drüber: eine Aufgabe mit einer Zahl wird genau an
die Stelle gesetzt, die ihrer Zahl entspricht (1 = erste Karte, 5 = fünfte Karte usw.). Der ganze Rest
ohne Prio bleibt zufällig und füllt die Lücken auf. Ein paar Sonderfälle, damit nix kaputtgeht: stehen
zwei Zeilen auf der gleichen Zahl, kriegt die erste den Platz und die nächste rutscht eine Position
weiter. Eine Lücke (z.B. eine 1 und eine 4, aber nichts dazwischen) wird mit zufälligen Karten aufgefüllt.
Und eine Zahl die größer ist als die Anzahl der Karten landet einfach ganz hinten.

## Layout und Bedienung (erstmal fürs Handy gedacht, soll aber auch am Desktop laufen)

Die ganze App ist ein einziger Vollbild-Screen. Alles schön mittig, vertikal wie horizontal. Die Karten
werden maximal 420px breit, am Desktop sitzt das Ganze zentriert im Viewport.

So ist eine Karte aufgebaut, von oben nach unten:

- Bild (die oberen ca. 60% der Karte): das Bild aus der Bild-URL, object-fit: cover, Hochformat, oben leicht
  abgerundete Ecken. Das vielbunt-Logo (weiß, als SVG direkt im HTML drin) klebt oben links auf dem Bild und
  ist immer zu sehen. Es ist außerdem ein Link auf https://www.vielbunt.org, siehe Abschnitt Navigation.
- Infobereich (die unteren ca. 40%): weißer Hintergund. Da steht der Aufgabentitel (groß, fett, im
  vielbunt-Magenta #E6175F) und drunter die Beschreibung (grau #363738, normale Größe, höchstens 3 Zeilen,
  der Rest wird mit Ellipsis abgeschnitten). Ganz unten noch ein kleiner Pill-Badge mit der Arbeitsgruppe
  (Hintergrund #E6175F, weiße Schrift, rund).

Detailansicht (entweder nach oben wischen oder einfach auf die Karte tippen):
Da schiebt sich eine Ansicht von unten über die Karte. Drin steht die komplette Beschreibung ohne Kürzung,
die Arbeitsgruppe und ein deutlicher Button „Ich hab Interesse!" (magenta, weiße Schrift, mit Herz-Icon).
Tippt man den Button, wird die Aufgabe vorgemerkt (genau wie beim Wischen nach rechts) und es gehts weiter
zur nächsten Karte. Hat man die Aufgabe schon vorgemerkt, steht da stattdessen „✓ Bereits gemerkt" (grün,
nicht mehr klickbar). Nach unten wischen oder das „×" tippen macht die Detailansicht wieder zu.

## Intro / Onboarding

Wenn jemand zum allerersten Mal vorbeischaut, kommt einmalig ein kleiner Willkommens-Screen (magenta
Overlay im vielbunt-Look mit Logo). Der erklärt die Bedienung in vier knappen Schritten:

- ♥ Nach rechts wischen: die Aufgabe interessiert dich
- ✕ Nach links wischen: eher nichts für dich
- ↑ Tippen oder nach oben wischen: zeigt alle Details
- → Interesse bestätigen: wir melden uns bei dir

Mit dem Button „Los geht's!" verschwindet das Intro. Dass man es schon gesehen hat, merken wir uns nur
lokal im Browser (`localStorage`, Schlüssel `mitmatch_intro_seen`). Da geht also nix an irgendeinen Server
raus, keine Cookies, kein Tracking. Der Zugriff ist komplett in try/catch verpackt: falls jemand
localStorage blockiert hat (z.B. im strengen Privatmodus), kommt das Intro halt jedes Mal, aber es kracht
nichts. Das Intro lädt unabhängig von den CSV-Daten, die ziehen wir parallel im Hintergrund.

## Das mit dem Wischen

Es braucht Touch-Events (touchstart/touchmove/touchend) UND Maus-Events, damit das auch am Desktop per
Drag geht. Die Karte folgt dabei in Echtzeit dem Finger oder der Maus und dreht sich leicht mit (maximal
etwa 15 Grad in beide Richtungen).

- Nach rechts wischen (oder mehr als 80px nach rechts ziehen): Interesse. Die Aufgabe wird vorgemerkt
  (Mehrfachauswahl, siehe unten), kurz blitzt die Toast-Meldung „♥ Gemerkt!" auf, dann kommt die nächste
  Karte.
- Nach links wischen (oder mehr als 80px nach links): kein Interesse, nächste Karte.
- Nach oben wischen (oder mehr als 60px nach oben): Detailansicht auf.
- Lässt man unter dem Schwellwert los, hüpft die Karte animiert zurück in die Mitte.

Während man wischt, blendet links ein rotes „✗" und rechts ein grünes „♥" ein, je nach Richtung und wie
weit man schon gezogen hat (Opacity geht von 0 bis 1).

Und für alle ohne Touchscreen gibts unter der Karte noch zwei große runde Buttons: ✗ (links, rot) und
♥ (rechts, grün). Tun das gleiche wie das Wischen.

## Mehrere auswählen und dann Kontakt aufnehmen (statt einzelnem Match-Screen)

Früher kam nach jedem Rechts-Wisch sofort eine einzelne Kontaktaufforderung. Jetzt sammelt die App
stattdessen alle vorgemerkten Aufgaben ein:

- Jeder Rechts-Wisch (oder eben „Ich hab Interesse!") packt die Aufgabe in eine interne Liste. Doppelte
  Einträge fliegen dabei raus.
- Sobald mindestens eine Aufgabe vorgemerkt ist, taucht unter der Karte eine grüne Leiste auf, mit einem
  kleinen Zähler-Badge und dem Text „Matches bestätigen". Tippt man drauf, geht das Kontaktformular auf.
- So kann man erst in Ruhe mehrere Aufgaben durchgehen und am Ende gebündelt Kontakt aufnehmen. Muss man
  aber nicht, man kann sich auch sofort melden sobald man was gefunden hat.

## Kontaktformular und Mailversand

Das Kontaktformular schiebt sich von unten über die App. Drin ist:

- Die vorgemekten Aufgaben als Chips, damit man nochmal sieht woran man eigentlich Interesse hat.
- Pflichtfeld „Dein Name".
- Pflichtfeld „Deine E-Mail-Adresse", wird auch aufs Format geprüft.
- Eine Datenschutz-Checkbox (Pflicht) mit genau diesem Text:
  „Mit Setzen des Häkchens im nebenstehenden Kontrollkästchen erklärst du dich einverstanden, dass die
  von dir angegebenen Daten elektronisch erhoben und gespeichert werden. Deine Daten werden dabei nur zu
  streng zweckgebundener Bearbeitung und zur Beantwortung deiner Anfrage genutzt. Diese Einwilligung
  kannst du jederzeit durch Nachricht an uns widerrufen. Im Falle des Widerrufs, werden deine Daten
  umgehend gelöscht. Weitere Informationen entnimmst du bitte unserer Datenschutzerklärung:
  https://www.vielbunt.org/datenschutzerklaerung/".
- Button „Absenden". Klappt es, ersetzt ein kleiner Danke-Screen das Formular. Geht was schief, kommt eine
  freundlich formulierte Fehlermeldung und der Button wird wieder klickbar.

Verschickt wird das Ganze ohne eigenes Backend, einfach über die WordPress-Installation die eh schon da ist:

- Das Frontend schickt die Daten (Name, Mail, Liste der Aufgabentitel) per `fetch` als JSON-POST an
  `mitmatch-mail.php`.
- `mitmatch-mail.php` liegt im selben Ordner wie die HTML-Datei, und das ist gleichzeitig das
  WordPress-Hauptverzeichnis (da wo auch `wp-load.php` liegt). Das Skript zieht sich WordPress rein und
  verschickt die Mail dann mit `wp_mail()` an die Adresse aus der Konstante `MITMATCH_RECIPIENT`
  (standardmäßig info@vielbunt.org). Als Reply-To setzt es die Mailadresse der Person die das Formular
  ausgefüllt hat.
- Die Eingaben werden serverseitig nochmal mit `sanitize_text_field` und `sanitize_email` saubergemacht
  und geprüft. Zurück kommt JSON, also entweder `{ success: true }` oder `{ success: false, error: "..." }`.

## Der Schluss-Screen

Wenn man durch alle Karten durch ist:

- vielbunt-Logo zeigen (weiß auf magenta Hintergrund).
- Text „Du hast alle Aufgaben gesehen!".
- Hat man Aufgaben vorgemerkt: kurz die Anzahl nennen und einen Button „Matches bestätigen →", der das
  Kontaktformular aufmacht.
- Hat man keine vorgemerkt: „Hast du eigene Ideen? Schreib uns: info@vielbunt.org" als Mailto-Link.
- Button „Von vorne beginnen": mischt die Karten neu, leert die Merkliste und gehts wieder von vorn los.

## Navigation (zurück zu vielbunt.org)

- Am Handy (unter 500px): ein rundes Haus-Icon oben rechts (mit dem gleichen Abstand wie das vielbunt-Logo),
  das auf https://www.vielbunt.org verlinkt.
- Am Desktop (ab 500px): stattdessen oben links ein größerer Text-Link „← Zurück zu vielbunt.org". Es wird
  immer nur eine von beiden Varianten gezeigt, nie beide gleichzeitig.
- Dazu ist auch noch das vielbunt-Logo oben links auf jeder Karte ein direkter Link zu vielbunt.org. Ein
  Klick aufs Logo macht aber NICHT die Detailansicht auf (das Event wird abgefangen), der Rest der Karte
  verhält sich ganz normal.

## Corporate Design von vielbunt

Die beigelegten Dateien zeigen wie es aussehen soll. Bitte genau an diese Werte halten.

Farben:

- Primär bzw. Aktionsfarbe: #E6175F (Magenta/Pink)
- Textfarbe statt Schwarz: #363738 (Dunkelgrau)
- Gelb (Akzent): #FFCB03
- Grün (Akzent): #41B73D
- Blau (Akzent): #13A3DC
- Lila (Akzent): #6546B4
- Hintergrund der App: #F5F5F5 (ganz helles Grau)

Schrift:

- Google Font „Inter" laden, alternativ „Nunito", beide über das Google-Fonts-CDN.
- Überschriften fett (700 bis 900), normaler Text in 400.
- Alles in #363738, die Highlights in #E6175F.

Logo:

- Das vielbunt-Logo liegt als SVG bei (vielbunt_logo_full_white.svg). Den SVG-Code direkt ins HTML packen.
  Zu sehen ist es auf der Karte (oben links, weiß), im Intro und auf dem Schluss-Screen (mittig, weiß auf
  magenta).

Allgemein:

- Ecken leicht abgerundet (border-radius: 16px bei den Karten, 8px bei Buttons und Badges).
- Schatten: box-shadow: 0 8px 32px rgba(0,0,0,0.18) für die Karten.
- Mutig, bunt, modern, eben so wie die beigelegten Sharepics.

## Technisches

- Frontend: eine einzige HTML-Datei, kein Build-Prozess, keine externen Abhängigkeiten außer dem
  Google-Fonts-CDN. Kein Framework (kein React, kein Vue), einfach Vanilla JS und CSS.
- Backend: nur das schlanke `mitmatch-mail.php` neben der WordPress-Installation, das `wp_mail()` nutzt.
- Responsive: auf Handys (so 320 bis 430px breit) muss es richtig gut laufen, am Desktop einfach zentriert.
- Während das CSV lädt, dreht sich eine Ladeanimation (Spinner in #E6175F).
- Fehlerbehandlung: wenn das CSV mal nicht lädt, kommt eine freundlich Fehlermeldung auf Deutsch. Liegt
  noch ein gecachtes CSV vor, bleiben wir einfach bei dem und schlucken den Fehler still.
- localStorage nutzen wir an zwei Stellen, beides rein lokal und ohne Tracking: einmal fürs einmalige
  Intro (`mitmatch_intro_seen`) und einmal als Zwischenspeicher fürs CSV (`mitmatch_csv_cache`). Letzteres
  ist ein simples stale-while-revalidate: beim Start zeigen wir sofort die zuletzt gespeicherten Aufgaben
  (kein Spinner für Wiederkehrer) und laden parallel frisch nach. Geänderte Daten werden nur dann auf den
  Schirm geholt, wenn man noch nicht angefangen hat zu wischen, und auch nur wenn sich wirklich was geändert
  hat. Den Fortschritt in der App selbst speichern wir nirgends, neu anfangen geht übers Neuladen oder den
  „Von vorne beginnen"-Button.

## Performance / Ladezeit

Ein paar Sachen sind bewusst auf Tempo getrimmt:

- Bilder laufen über das Jetpack/Photon-CDN von WordPress (`i0.wp.com`) statt direkt vom Origin. Das liefert
  WebP statt JPEG, skaliert auf die gebrauchte Breite (`?w=860&quality=75`) und bringt anständige
  Cache-Header mit. Klappt das CDN mal nicht, fällt das Bild per onerror auf das Original zurück und erst
  dann auf einen Platzhalter. Die `<img>` tragen `decoding="async"`.
- Das CSV wird wie oben beschrieben lokal gecacht (stale-while-revalidate), damit Wiederkehrer nicht auf
  den Google-Sheets-Abruf warten müssen.
- Die Wisch-Listener (move/end) hängen genau einmal global am window und teilen sich einen Zustand, statt
  bei jeder neuen Karte neue Listener anzuhängen. Touchmove ist passive, weil wir nie preventDefault rufen.
