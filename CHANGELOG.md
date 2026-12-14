# Changelog

## 2026.1.26

### Anmeldung und Konto
- Ein Login-Konto kann mehrere Charaktere haben, jeder mit eigener Rolle, Personalakte, eigenem Postfach und eigenen Rechten. Wer zwei Rollen auf dem Server spielt, braucht dafür kein zweites Discord-Konto mehr
- Mit mehr als einem aktiven Charakter fragt ignis nach der Anmeldung über Discord oder Sync, mit welchem es weitergeht. Gewechselt wird später im Benutzermenü, in efOS oder unter `/characters`. Das Tablet meldet den zuletzt gewählten Charakter an und fragt dann, wer es übernimmt
- Beim Update bekommt jeder bestehende Benutzer ein eigenes Konto, zusammengelegt wird nichts. Teilen sich schon mehrere Benutzer eine Discord-ID, trägt nur das Konto des ältesten sie, der Discord-Login landet also beim selben Benutzer wie vorher. Ein neu angelegter Benutzer mit bekannter Discord-ID und eine Einladung, die ein vorhandenes Konto einlöst, werden zu einem weiteren Charakter dieses Kontos
- Design und Sprache gelten für alle Charaktere eines Kontos

### efOS
- Die App-Symbole auf dem Schreibtisch sind Glaskacheln mit weichen Wellen

### Sicherheit
- carbon steht auf 3.15.2, guzzle auf 8.7.0 und html5 auf 2.13.0. Die Versionen davor hatten bekannte Lücken: lange Zeitspannen und Formatangaben konnten bei carbon die CPU auslasten, guzzle gab Proxy-Zugangsdaten an das Ziel weiter und las Antwort-Header falsch, und html5 (für die PDFs über dompdf) machte aus harmlosen Attributen mit Seitenvorschub gefährliche
- Außerdem neuer: monolog 3.13.0, oauth2-client 2.10.0, cron-expression 3.6.1 und phpdotenv 5.8.1

### Behoben
- In der Fahrzeugverwaltung ließ sich ein vorhandenes Fahrzeug nicht speichern. Nach „Speichern“ passierte nichts, ohne Fehlermeldung, und das Formular ging nur über Abbrechen zu. Dasselbe traf jedes Formular im Drawer, das ein Feld `id` mitschickt
- Im eNOTF-Monitor galt der Code eines neuen Berichts sofort als abgelaufen, wenn PHP und Datenbank in verschiedenen Zeitzonen laufen (etwa PHP in Europe/Berlin, die Datenbank in UTC). Die Gültigkeit wird jetzt mit der Uhr der Datenbank geprüft

Dazu gehören ui 1.17.1 und editor 0.15.2.

## 2026.1.25

Fasst die Beta 2026.1.25 und die Fehlerbehebungen danach für alle zusammen, die bei 2026.1.24 stehen.

### Personal
- In der Mitarbeiterliste bekommen markierte Zeilen eine Aktionsleiste: Dienstgrad setzen, archivieren (nach Rückfrage auf den ersten Archiv-Dienstgrad) oder nur die Auswahl als CSV exportieren. Ein Dienstgrad aus der Leiste landet genauso im Verlauf wie einer aus dem Profil. Wer nur `personnel.view` hat, sieht nur den Export
- In der Personalakte sehen Leser nur ausgefüllte Stammdaten, Bearbeiter weiter auch die leeren. Charakter-ID, Discord-ID, Dienstnummer und Akten-ID haben einen Knopf zum Kopieren. Kommentare und Dokumente zeigen ihre Anzahl in der Überschrift, archivierte Dokumente zählen nicht mit
- Links auf Mitarbeiter in Dokumenten, auf der Kontoseite und bei den Registrierungscodes zeigen beim Überfahren dieselbe Karte wie die Mitarbeiterliste
- Das Abzeichen eines Dienstgrads lässt sich im Dialog direkt hochladen (PNG, JPEG, WebP oder GIF bis 1 MB). Eine Datei unter `assets/img/dienstgrade` auszutauschen änderte nichts an der Anzeige, weil nur die Kopie in `public/` ausgeliefert wird

### Dokumente
- Falsch ausgestellte Dokumente lassen sich endgültig löschen. PDF und Eintrag sind dann weg, im Verlauf des Profils und im Audit-Log bleibt ein Vermerk, und unter `/verify` ist der Prüfcode unbekannt. Löschen braucht das Recht, Dokumente zu verwalten
- Im Profil lassen sich externe PDFs hochladen, etwa anerkannte Lehrgangsnachweise anderer Organisationen (nur PDF, bis 10 MB). Sie stehen im Profil und unter „Meine Dokumente“, wo jetzt auch die ausgestellten Editor-Dokumente stehen
- Der Editor kann einen Papierhintergrund für Briefköpfe und Vorlagen hinterlegen

### Fahrzeuge
- Fahrzeuge haben eine Einsatzbereitschaft: einsatzbereit, eingeschränkt, Werkstatt oder außer Dienst. Sie wird nur von Hand gesetzt, der Abgleich mit dem EMD ändert sie nie
- Über der Liste steht pro Zustand ein Filter mit Anzahl. Wer Fahrzeuge bearbeiten darf, ändert die Bereitschaft direkt in der Spalte oder für mehrere Fahrzeuge auf einmal

### Ausbildung
- Die Übersicht beginnt mit der nächsten Einheit aus dem neuesten laufenden Lehrgang
- Der Kopf eines Lehrgangs nennt Module, Termine, Prüfungen und den Anmeldeschluss
- Im Reiter Fortschritt zeigt ein Ring über der Matrix, wie viele noch nicht angefangen haben, dabei sind, hinterherhängen oder fertig sind

### Anmeldung und Konto
- Auf der Anmeldeseite steht Discord jetzt oben. Der Einladungscode liegt in einem eingeklappten Bereich, der nach einem falschen Code offen bleibt, und jeder Fehler hat eine eigene Überschrift
- Das Benutzermenü führt zum eigenen Profil, zu Dokumenten, Anträgen und Protokollen. Die Anzeige-Einstellungen sind in ein Untermenü gewandert
- Das Suchfeld sagt, was es findet, und die Suche kennt auch außerhalb von efOS die zuletzt geöffneten Seiten
- Rückfragen beim Erneuern des Kalender-Tokens, beim Löschen von eNOTF-Links und Kategorien und beim Abgeben einer Prüfung kommen als Dialog von ignis statt als Browser-Fenster

### Docker
- `docker-compose.prod.yml` hat einen optionalen Caddy für HTTPS. Mit `COMPOSE_PROFILES=https` in der `.env` startet er, holt das Zertifikat für die Domain aus `SYSTEM_URL` und setzt die Header, die ignis hinter einem Proxy braucht
- `docker/install.sh` richtet einen frischen Linux-Server in einem Schritt ein: installiert Docker, falls es fehlt, fragt nach Domain und Discord-Zugangsdaten, erzeugt das Datenbank-Passwort, schreibt die `.env`, startet alles und wartet, bis ignis läuft. Alle Antworten können auch aus Umgebungsvariablen kommen, so läuft es auch per cloud-init

### Sicherheit
- twig ist auf 3.31.1 gehoben. Die Version davor war von mehreren Lücken in der Sandbox betroffen

### Behoben
- Im Dokument-Editor wurde ein automatisch ausgefülltes Feld im dunklen Design beim Anklicken weiß und unlesbar
- Im fireTab ließ sich im Reiter Atemschutz kein Trupp anlegen oder löschen, das Tablet schickte die Anfrage an eine Adresse, die es nicht mehr gibt (404)

Dazu gehören ui 1.15.0 und editor 0.15.2.

## 2026.1.25-beta

### Personal
- In der Mitarbeiterliste bekommen markierte Zeilen eine Aktionsleiste: Dienstgrad setzen, archivieren (nach Rückfrage auf den ersten Archiv-Dienstgrad) oder nur die Auswahl als CSV exportieren. Ein Dienstgrad aus der Leiste landet genauso im Verlauf wie einer aus dem Profil. Wer nur `personnel.view` hat, sieht nur den Export
- In der Personalakte sehen Leser nur ausgefüllte Stammdaten, Bearbeiter weiter auch die leeren. Charakter-ID, Discord-ID, Dienstnummer und Akten-ID haben einen Knopf zum Kopieren. Kommentare und Dokumente zeigen ihre Anzahl in der Überschrift, archivierte Dokumente zählen nicht mit
- Links auf Mitarbeiter in Dokumenten, auf der Kontoseite und bei den Registrierungscodes zeigen beim Überfahren dieselbe Karte wie die Mitarbeiterliste

### Dokumente
- Falsch ausgestellte Dokumente lassen sich endgültig löschen. PDF und Eintrag sind dann weg, im Verlauf des Profils und im Audit-Log bleibt ein Vermerk, und unter `/verify` ist der Prüfcode unbekannt. Löschen braucht das Recht, Dokumente zu verwalten
- Im Profil lassen sich externe PDFs hochladen, etwa anerkannte Lehrgangsnachweise anderer Organisationen (nur PDF, bis 10 MB). Sie stehen im Profil und unter „Meine Dokumente“, wo jetzt auch die ausgestellten Editor-Dokumente stehen
- Der Editor kann einen Papierhintergrund für Briefköpfe und Vorlagen hinterlegen

### Fahrzeuge
- Fahrzeuge haben eine Einsatzbereitschaft: einsatzbereit, eingeschränkt, Werkstatt oder außer Dienst. Sie wird nur von Hand gesetzt, der Abgleich mit dem EMD ändert sie nie
- Über der Liste steht pro Zustand ein Filter mit Anzahl. Wer Fahrzeuge bearbeiten darf, ändert die Bereitschaft direkt in der Spalte oder für mehrere Fahrzeuge auf einmal

### Ausbildung
- Die Übersicht beginnt mit der nächsten Einheit aus dem neuesten laufenden Lehrgang
- Der Kopf eines Lehrgangs nennt Module, Termine, Prüfungen und den Anmeldeschluss
- Im Reiter Fortschritt zeigt ein Ring über der Matrix, wie viele noch nicht angefangen haben, dabei sind, hinterherhängen oder fertig sind

### Anmeldung und Konto
- Auf der Anmeldeseite steht Discord jetzt oben. Der Einladungscode liegt in einem eingeklappten Bereich, der nach einem falschen Code offen bleibt, und jeder Fehler hat eine eigene Überschrift
- Das Benutzermenü führt zum eigenen Profil, zu Dokumenten, Anträgen und Protokollen. Die Anzeige-Einstellungen sind in ein Untermenü gewandert
- Das Suchfeld sagt, was es findet, und die Suche kennt auch außerhalb von efOS die zuletzt geöffneten Seiten
- Rückfragen beim Erneuern des Kalender-Tokens, beim Löschen von eNOTF-Links und Kategorien und beim Abgeben einer Prüfung kommen als Dialog von ignis statt als Browser-Fenster

### Docker
- `docker-compose.prod.yml` hat einen optionalen Caddy für HTTPS. Mit `COMPOSE_PROFILES=https` in der `.env` startet er, holt das Zertifikat für die Domain aus `SYSTEM_URL` und setzt die Header, die ignis hinter einem Proxy braucht
- `docker/install.sh` richtet einen frischen Linux-Server in einem Schritt ein: installiert Docker, falls es fehlt, fragt nach Domain und Discord-Zugangsdaten, erzeugt das Datenbank-Passwort, schreibt die `.env`, startet alles und wartet, bis ignis läuft. Alle Antworten können auch aus Umgebungsvariablen kommen, so läuft es auch per cloud-init

### Sicherheit
- twig ist auf 3.31.1 gehoben. Die Version davor war von mehreren Lücken in der Sandbox betroffen

Dazu gehören ui 1.15.0 und editor 0.15.1.

## 2026.1.24

Fasst die Betas 2026.1.8 bis 2026.1.24 für alle zusammen, die bei 2026.1.7 stehen.

### efOS: ignis als Desktop und Tablet
- ignis lässt sich jetzt auch als Desktop oder als Tablet bedienen, im Benutzermenü unter „Oberfläche“. Die Wahl gilt für dieses Gerät, „Klassisch“ bleibt die Vorgabe. „Automatisch“ wählt je nach Bildschirm zwischen Desktop und Tablet
- Im Desktop werden die Bereiche zu Apps im Dock, jede Seite öffnet in einem eigenen Fenster. Fenster lassen sich verschieben, an allen Kanten in der Größe ändern und für Hälften und Viertel an den Rand ziehen, sichtbare Zonen zeigen dabei, wo sie andocken. Die Fensterübersicht (F3) zeigt alle auf einmal
- Im Tablet steht ein Startbildschirm mit allen Apps, jede App läuft im Vollbild. Zwei Apps nebeneinander, Slide Over und Wischen an der Home-Leiste zum Wechseln sind dabei. Ein Wisch vom linken Fensterrand geht eine Seite zurück, am Seitenanfang nach unten ziehen lädt neu
- Die Menüleiste hat Systemmenü, App, „Ablage“, „Gehe zu“ und „Fenster“. Alt N öffnet ein neues Fenster, Alt W schließt es, Alt Q beendet die App, Alt ← und Alt → blättern zurück und vor. Strg P und „Drucken …“ drucken nur den Inhalt des vorderen Fensters
- Formulare, die in der klassischen Oberfläche von rechts hereinfahren, öffnen als Tab im Fenster, aus dem sie kommen. Mehrere können gleichzeitig offen sein, ein Punkt am Tab zeigt ungespeicherte Eingaben
- Mitarbeiter, Fahrzeug und Mangel lassen sich aus „Ablage“ in einer Zeile anlegen. Was zu einer Auswahl passt, etwa Dienstgrad, Fahrzeug oder Kategorie, wird erkannt, der Rest ist Name oder Titel
- Die Suche klappt am Desktop unter der Lupe in der Menüleiste auf. Jeder Treffer trägt das Symbol seiner App, ohne Eingabe zeigt die Suche, was zuletzt offen war
- Der Schreibtisch zeigt die Kennzahlen und Hinweise der Übersicht als Widgets. Benachrichtigungen erscheinen als Banner oben rechts und gestapelt nach App in der Mitteilungszentrale, dort stehen auch die offenen Aufgaben. „Nicht stören“ hält die Banner zurück
- Das Kontrollzentrum stellt Darstellung, Dichte, Oberfläche, Dockgröße und Vergrößerung ein und legt fest, was die vier Bildschirmecken auslösen. Der Regler „Durchscheinend“ macht Fenster und Leisten durchlässig für den Hintergrund, der Leistungsmodus schaltet das ab
- Nach fünf Minuten ohne Eingabe legt sich ein Ruhebildschirm mit Uhrzeit, Datum, neuen Mitteilungen und der Zahl im Posteingang über den Schreibtisch
- Ein Link lässt sich aus einem Fenster auf ein Feld in einem anderen ziehen, dann steht dort sein Name, bei einer Auswahlliste wird der passende Eintrag gewählt
- Fenster zeigen beim Laden ein Skelett der Seite. Kann ein Fenster eine Seite nicht laden, steht dort warum, mit „Erneut laden“ und „Im Browser öffnen“. Ohne Netz lädt es von selbst neu, sobald die Verbindung zurück ist
- Am Desktop gibt es Mauszeiger im Stil des Mac (aus apple_cursor, GPL 3.0)
- eNOTF und fireTab stehen im Dock, öffnen aber weiter ihre eigene Oberfläche

### Ausbildung
- Neues Plugin Ausbildung, ab Werk an. Lehrgangsarten haben einen Lehrplan aus Modulen und Lerneinheiten (Datei, Artikel, Link, Wissensartikel, Termin, Präsentation), Voraussetzungen und eine Start- und Abschlussqualifikation. Lehrgänge haben Leitung, Ausbilder, Plätze, Anmeldung mit Warteliste und einen Status von geplant bis abgeschlossen
- Teilnehmer arbeiten ihre Einheiten ab. Ein PDF gilt als gelesen, wenn jede Seite einmal offen war. Termine stehen im Kalender, die Anwesenheit hakt sie ab
- Artikel schreibt man im Editor mit Bildern, Hinweisboxen (Hinweis, Wichtig, Tipp) und YouTube- oder Vimeo-Videos. Ein Video lädt erst, wenn man auf Abspielen klickt, vorher geht nichts an YouTube oder Vimeo
- Zu jeder Lehrgangsart gehört ein Fragenpool mit Themen, acht Fragetypen und Import und Export als CSV oder JSON. Theorieprüfungen ziehen ihre Fragen aus dem Pool und laufen mit Zeitlimit, Praxisprüfungen nutzen einen Bewertungsbogen, auf Wunsch mit zweitem Prüfer. Freitexte bewerten die Prüfer im Reiter Bewertungen
- Im Fragenpool schlägt die KI auf Wunsch neue Fragen vor, nur aus dem Material, das man auswählt. Die Vorschläge kommen ausgeschaltet und mit Quelle in den Pool und gehen erst in Prüfungen, wenn jemand sie prüft und anschaltet. Die KI läuft über die EmergencyForge-Konsole, die sie je Instanz mit einem Monatsbudget freischaltet. Bevor zum ersten Mal Material an Anthropic geht, bestätigt ein Administrator das einmal
- Wer den letzten Pflichtteil besteht, hat bestanden. ignis hebt dann die Qualifikation an, stellt die Urkunde aus und meldet das Ergebnis, auf Wunsch auch mit Bekanntgabe und Folgeaufgabe. Was passiert, stellt man im Reiter Abschluss der Lehrgangsart ein
- Urkunden tragen einen Prüfcode mit QR-Code. Unter `/verify` prüft jeder ohne Anmeldung, ob eine Urkunde echt ist und noch gilt, höchstens 20 Mal in der Stunde. Mit `training.manage` lässt sich eine Urkunde mit Begründung widerrufen, auf Wunsch samt Qualifikation oder Fachdienst
- 30 Tage vor Ablauf einer Qualifikation bekommen die Person und die Leitung einen Hinweis
- Neu sind die Vorlagen Urkunde und Lehrgangszertifikat

### Ausbildung: Live-Vortrag
- Eine Präsentation hält die Leitung oder ein Ausbilder am Termin über „Vortrag starten“. Die Teilnehmer bekommen eine Benachrichtigung und folgen im Browser: gleiche Folie, Zeichnungen, Laserpointer und Pause kommen bei ihnen an. Folien als PDF oder PowerPoint sind freiwillig, ein Vortrag geht auch nur mit geteiltem Bildschirm
- Der Host kann Folien vergrößern, verschieben und drehen, die Zuschauer sehen denselben Ausschnitt. Den Vortrag kann er an einen anderen Ausbilder weiterreichen, der ihn erst annehmen muss
- Statt der Folien kann der Host seinen Bildschirm teilen, auch darauf gehen Laser und Stift. Mit EF Sync läuft das über den Medienserver von EmergencyForge, ohne EF Sync geht das Bild direkt an höchstens 15 Zuschauer. Teilen geht nur aus einem normalen Browser, im Tablet im Spiel kann man zuschauen
- Ein eigener LiveKit-Server lässt sich mit `LIVEKIT_URL`, `LIVEKIT_API_KEY` und `LIVEKIT_API_SECRET` in der `.env` eintragen, EF Sync braucht es dann nicht. Wie man ihn aufsetzt, steht unter https://docs.emergencyforge.de/ignis/livekit/
- Wer einen Browser-Tab teilt, kann dessen Ton mitsenden. Übertragen wird nur der Ton dieses Tabs, nie das Mikrofon und nicht der Ton anderer Programme
- Teilnehmer können schriftlich Fragen stellen, bis zu 500 Zeichen und fünf in der Minute. Die Fragen sehen nur Leitung und Ausbilder, mit dem Ende des Vortrags sind sie weg
- Leitung und Ausbilder sehen ein Protokoll, wer wann gekommen und gegangen ist. Nach dem Ende schlägt ignis die Anwesenheit vor, eingetragen wird erst beim Speichern
- Je Einheit legt ein Schalter fest, ob Teilnehmer die Folien nach dem Vortrag weiter ansehen dürfen. Herunterladen können sie sie nicht

### Personal und Konto
- RD-Stufe, FW-Stufe und Fachdienste ändern sich über einen gemeinsamen Weg, jede Änderung steht gleich im Verlauf. Neu ist die Verlaufsart Ausbildung
- Plugins können eigene Karten ins Personalprofil setzen
- Oben rechts steht bei einem Konto mit verknüpftem Mitarbeiter dessen Name mit Profilbild, im Kontomenü dazu der Dienstgrad. Ohne Verknüpfung bleibt es beim Benutzernamen
- Aus der Einladungsliste lassen sich Einladungen per Discord verschicken, bei jeder offenen Einladung eines Mitarbeiters mit Discord-ID. Die Nachricht nennt, bis wann die Einladung gilt. Lehnt Discord sie ab, vermerkt ignis das mit Grund, die Einladung bleibt gültig

### Dokumente
- Vorlagen haben Fassungen: Wer eine schon benutzte Vorlage ändert, legt eine neue an. Laufende Entwürfe behalten ihren Text und zeigen einen Hinweis, wenn es eine neuere Fassung gibt
- Briefköpfe unter Einstellungen teilen Ränder, Kopf- und Fußzeilen über mehrere Vorlagen. Das neue Recht `personnel.documents.approve` regelt Felder, die nur bestimmte Personen ausfüllen dürfen
- Ausstellen schreibt einen Eintrag ins Personalprofil und benachrichtigt das verknüpfte Konto
- Dienstgrad und RD-Qualifikation sind auf Beförderungs-, Ernennungs- und Ausbildungsurkunden Auswahllisten aus den Stammdaten. Im Felddialog des Vorlageneditors lassen sich beide Listen als Quelle wählen
- Urkunden im Querformat zeigen die Fußzeile vollständig

### Design
- Neu unter Einstellungen › System › Design: eigenes CSS, das ignis nach seinem eigenen lädt. SCSS geht auch, es wird beim Speichern übersetzt, und bei einem Fehler steht die Zeile dabei
- Unter „Editor-Stile“ legt man Stile für den Editor an, als Absatzstil oder für eine markierte Textstelle. Sie stehen dann in Dokumenten, Mails, der Wissensdatenbank und in Lerneinheiten im Menü „Stil“ und gelten auch im PDF
- Eigenes JavaScript für den Kopf und das Ende jeder Seite darf nur ein Admin+ ändern, denn so ein Skript handelt im Namen jedes Nutzers
- Jede Änderung steht im Audit-Log. Mit `?safemode=1` an der Adresse schaltet ignis eigenes CSS und JavaScript ab, bis man den Modus über die gelbe Leiste unten beendet. eNOTF und fireTab laden keinen eigenen Code
- Favicons und das Zeichen in der Topbar sind ein App-Icon auf oranger Kachel, im Logo-Schriftzug folgt die Kachel weiter der Akzentfarbe. Das Logo darf 5 MB groß sein

### Einstellungen
- Auf jeder Einstellungsseite zeigt die Seitenleiste die Bereiche der Einstellungen, ganz oben „Zurück“ und „Übersicht“. Von einem Bereich zum nächsten geht es direkt
- Updates, Plugins, Leistung, Telemetrie, Logs und Cronjobs stehen als Gruppe „Wartung“ in der Seitenleiste und auf der Übersicht
- Die Suche (Strg K) findet einzelne Felder der System-Konfiguration, etwa die Hauptfarbe, und springt direkt hin

### Mail und Kalender
- Doppelklick, Enter oder „Öffnen“ in der Vorschau holen eine Mail auf eine eigene Seite in voller Breite, in efOS in ein eigenes Fenster neben dem Postfach
- Eine Mail an die eigene Adresse liegt im Posteingang und unter Gesendet
- Im Kalender hat jede Kategorie eine feste Farbe, mit der neue Termine starten, etwa Schulung grün und Besprechung blau. Eine selbst gewählte Farbe bleibt

### Sprache
- ignis kann Englisch als zweite Sprache anbieten. Mit `APP_LOCALES=de,en-GB` in der `.env` erscheint im Kontrollzentrum „Sprache“, und jedes Konto wählt dort selbst. Auf Englisch wechseln bisher nur die Texte von Fenstern, Menüleiste und Kontrollzentrum, die Seiten von ignis bleiben deutsch. Ohne den Eintrag ändert sich nichts

### Tablet im Spiel
- Der Tablet-Login über ef_bridge funktioniert auch auf Instanzen hinter der EmergencyForge Console, die Sitzung bleibt nach der Anmeldung bestehen
- Die Console gibt die Discord-ID bei jeder Anmeldung mit, sie steht danach am Konto, sofern kein anderes aktives Konto sie schon hat. Dafür muss Discord im Konto verknüpft sein, und jeder meldet sich nach dem Update einmal neu an
- Die Anmeldeseite zeigt im Spiel weder den Discord-Knopf noch das Feld für den Einladungscode, beides lässt sich im Tablet nicht öffnen. Dort steht, dass sich das Tablet selbst anmeldet und man es sonst schließen und neu öffnen soll
- Mit `?ui=tablet` in der Adresse stellt ef_bridge beim Öffnen gleich die Tablet-Oberfläche ein

### eNOTF, fireTab und MANV
- Im Vitalwerte-Diagramm steht der Blutdruck als Spanne von systolisch bis diastolisch, alle Werte teilen sich eine Achse von 0 bis 300
- eNOTF, fireTab und die APIs nutzen englische Pfade, Reiter und Parameter, etwa `/enotf/monitor` statt `/enotf/schnittstelle` und `?mailbox=` statt `?postfach=`. Alte Adressen und Lesezeichen funktionieren weiter, auch die des Klinikmonitors mit `index.php`. Gespeicherte Links in Benachrichtigungen und Dashboard-Kacheln stellt das Update um
- Die Schnellsichtung auf der MANV-Patientenseite speichert über ein Formular. Ein alter oder vorab geladener Link ändert die Sichtungskategorie nicht mehr
- Das Fahrtenbuch filtert den Zeitraum mit einer Pille wie bei Fahrzeug und Fahrttyp statt mit zwei Datumsfeldern

### Betrieb und Sicherheit
- Im Container läuft der Cron in einer eigenen Schleife und hält keine Seitenaufrufe mehr auf, `CRON_LOOP=0` schaltet zurück. Geplante Aufgaben laufen nach deutscher Zeit, und eine Aufgabe, die noch läuft, startet nicht ein zweites Mal
- Hub-Mitteilungen werden höchstens einmal in der Stunde abgerufen, auch wenn der Hub nicht erreichbar ist
- `symfony/config` und `symfony/filesystem` stehen auf 7.4.23 und schließen zwei am 2026-11-04 gemeldete Sicherheitslücken

### Behoben
- Im fireTab ließ sich ein Einsatz nicht abschließen: nach „Jetzt abschließen“ kam die Seite „Formular abgelaufen (403)“. Der Abschluss geht wieder, das Protokoll landet in der QM-Sichtung
- Im Klinikportal für die Bettenverfügbarkeit endete die Anmeldung mit dem Zugangscode auf einer Fehlerseite (405). Anmelden und Speichern der Verfügbarkeit gehen wieder

Dazu gehören editor 0.13.0, training 0.7.0, mail 0.2.1, cron-scheduler 0.2.1, ui 1.14.0, i18n 0.1.0 und theme 0.1.0.

## 2026.1.24-beta

### fireTab
- Ein Einsatz ließ sich nicht abschließen: nach „Jetzt abschließen“ kam die Seite „Formular abgelaufen (403)“, egal wie oft man neu lud. Der Abschluss geht wieder, das Protokoll landet wie vorgesehen in der QM-Sichtung

### eNOTF
- Im Klinikportal für die Bettenverfügbarkeit endete die Anmeldung mit dem Zugangscode auf einer Fehlerseite (405). Anmelden und Speichern der Verfügbarkeit gehen wieder

### Design
- Neu unter Einstellungen › System › Design: eigenes CSS, das ignis nach seinem eigenen lädt. SCSS geht auch, es wird beim Speichern übersetzt, und bei einem Fehler steht die Zeile dabei
- Unter „Editor-Stile“ legt man Stile für den Editor an: Name, Klasse und ein paar CSS-Angaben, als Absatzstil oder für eine markierte Textstelle. Sie stehen dann in Dokumenten, Mails, der Wissensdatenbank und in Lerneinheiten im Menü „Stil“ und gelten auch im PDF
- Eigenes JavaScript für den Kopf und das Ende jeder Seite darf nur ein Admin+ ändern, denn so ein Skript handelt im Namen jedes Nutzers
- Jede Änderung steht im Audit-Log. Mit `?safemode=1` an der Adresse schaltet ignis eigenes CSS und JavaScript ab, bis man den Modus über die gelbe Leiste unten beendet. Das hilft, wenn eigener Code die Seite zerlegt hat. eNOTF und fireTab laden keinen eigenen Code

Dazu gehört theme 0.1.0.

## 2026.1.23-beta

### Ausbildung
- Fürs Bildschirmteilen im Vortrag lässt sich ein eigener LiveKit-Server eintragen, mit `LIVEKIT_URL`, `LIVEKIT_API_KEY` und `LIVEKIT_API_SECRET` in der `.env`. ignis nimmt ihn dann statt des Medienservers von EmergencyForge, EF Sync braucht es dafür nicht. Fehlt einer der drei Werte, bleibt es beim Medienserver von EmergencyForge und das Log nennt den Grund. Wie man den Server aufsetzt, steht unter https://docs.emergencyforge.de/ignis/livekit/
- Der Tooltip am Knopf zum Teilen sagt, welcher Server gerade dran ist
- Bei einem Vortrag unter einer Minute schlägt ignis Anwesenheit für alle vor, die ihn ganz gesehen haben

### Sprache
- ignis kann Englisch als zweite Sprache anbieten. Mit `APP_LOCALES=de,en-GB` in der `.env` erscheint im Kontrollzentrum „Sprache“, und jedes Konto wählt dort selbst. Auf Englisch wechseln bisher nur die Texte von Fenstern, Menüleiste und Kontrollzentrum, die Seiten von ignis bleiben deutsch. Ohne den Eintrag ändert sich nichts

### Einladungen
- Aus der Einladungsliste lassen sich Einladungen jetzt auch per Discord verschicken, bei jeder offenen Einladung eines Mitarbeiters mit Discord-ID. Unter dem Status steht, wann die letzte Nachricht rausging. Im Profil heißt der Knopf danach „Erneut senden“
- Die Discord-Nachricht nennt, bis wann die Einladung gilt. Lehnt Discord die Nachricht ab, vermerkt ignis das mit Grund, die Einladung bleibt gültig
- Erstellen und Löschen in der Einladungsliste stehen jetzt im Audit-Log, wie es vom Profil aus schon war

### Tablet
- Im Tablet im Spiel blieb der Bildschirm nach „Anmelden“ schwarz, bis die Resource neu startete. Discord und EF Sync lassen sich im Tablet nicht öffnen, darum zeigt die Anmeldeseite im Spiel weder diesen Knopf noch das Feld für den Einladungscode. Dort steht jetzt, dass sich das Tablet selbst anmeldet und man es sonst schließen und neu öffnen soll

### Weiteres
- Geplante Aufgaben laufen nach deutscher Zeit. Eine Aufgabe, die noch läuft, startet nicht ein zweites Mal
- Eine Mail an die eigene Adresse liegt jetzt im Posteingang und unter Gesendet

Dazu gehören editor 0.13.0, training 0.7.0, mail 0.2.1, cron-scheduler 0.2.1, ui 1.14.0 und i18n 0.1.0.

## 2026.1.22-beta

### Ausbildung
- Präsentation ist jetzt eine eigene Art von Lerneinheit. Die Folien hängen an der Einheit statt am Termin und sind freiwillig, eine Präsentation ohne Folien lässt sich genauso halten, etwa nur mit geteiltem Bildschirm. Ein Termin zu einer Präsentation bekommt „Vortrag starten“, die Karte „Folien“ am Termin gibt es nicht mehr
- Je Einheit legt ein Schalter fest, ob Teilnehmer die Folien nach dem Vortrag weiter ansehen dürfen oder nur währenddessen. Herunterladen können Teilnehmer sie nicht, und solange ein Vortrag läuft, lassen sich die Folien nicht austauschen
- Abgehakt wird eine Präsentation, sobald die Anwesenheit am Termin eingetragen ist. Sind die Folien danach einsehbar, zählt auch, wer sie selbst ganz durchgeht. Wer keinen Eintrag hat, lässt sich von Hand abhaken
- Folien, die bisher an einem Termin hingen, löst das Update vom Termin. Waren sie aus dem Lehrplan gewählt, bleiben sie dort in ihrer Einheit. Direkt am Termin hochgeladene Folien müssen an einer Präsentation neu hochgeladen werden. Ein Vortrag, der während des Updates läuft, wird beendet
- Bestehende Termine bekommen „Vortrag starten“, sobald ihre Einheit im Lehrplan auf Präsentation steht
- Der Host kann Folien vergrößern, verschieben und drehen, die Zuschauer sehen denselben Ausschnitt. Hochkante Seiten passen sich von selbst ein. Beim Start ist kein Zeichenwerkzeug mehr gewählt, sondern ein Zeiger, mit dem man blättert und den Ausschnitt verschiebt
- Zeigt der Vortrag gerade weder Folien noch einen Bildschirm, steht bei allen „Die Übertragung startet in Kürze“
- Laser und Stift gehen jetzt auch auf dem geteilten Bildschirm. Beim Wechsel zwischen Folien und Bildschirm verschwinden die Zeichnungen auf dem Bildschirm
- Laser und Striche kommen schneller an: Mit EF Sync laufen sie über den Medienserver von EmergencyForge, ohne EF Sync fragen die Zuschauer häufiger nach, solange gezeichnet wird. Der Laserpunkt gleitet, statt zu springen
- Wer einen Browser-Tab teilt, kann dessen Ton mitsenden. Übertragen wird nur der Ton dieses Tabs, nie das Mikrofon und nicht der Ton anderer Programme wie Discord oder des Spiels. Zuschauer können stummschalten und die Lautstärke regeln. Lässt der Browser Ton nicht von selbst zu, steht dort „Ton einschalten“
- Teilnehmer können im Vortrag schriftlich Fragen stellen, bis zu 500 Zeichen und fünf in der Minute. Die Fragen sehen nur Leitung und Ausbilder des Lehrgangs, mit Namen. Eine schriftliche Antwort sieht nur, wer gefragt hat, mündlich Beantwortetes hakt der Ausbilder ab. Mit dem Ende des Vortrags sind die Fragen weg
- Leitung und Ausbilder sehen im Vortrag und danach am Termin ein Protokoll: wer wann gekommen und gegangen ist, auch mehrfach. Wer länger als 90 Sekunden weg war und wiederkommt, steht mit einem neuen Eintrag darin

Dazu gehört training 0.5.0.

## 2026.1.21-beta

### Ausbildung
- Termine können Folien als PDF oder PowerPoint haben, und Leitung oder Ausbilder halten den Termin daraus als Live-Vortrag. Die Teilnehmer folgen im Browser: gleiche Folie, Zeichnungen, Laserpointer und Pause kommen bei ihnen an. Beim Start bekommen die Teilnehmer eine Benachrichtigung
- Den Vortrag kann der Host an einen anderen Ausbilder weiterreichen, der ihn erst annehmen muss. Nach dem Ende schlägt ignis die Anwesenheit vor, nach der Zeit, die jemand zugeschaut hat. Eingetragen wird erst beim Speichern
- Statt der Folien kann der Host seinen Bildschirm teilen, übertragen wird nur das Bild. Mit EF Sync läuft das über den Medienserver von EmergencyForge, ohne EF Sync geht das Bild direkt an jeden Zuschauer, dann an höchstens 15. Teilen geht nur aus einem normalen Browser, im Tablet im Spiel kann man zuschauen. Auf dem geteilten Bildschirm wird nicht gezeichnet, „Teilen beenden“ führt zurück zu den Folien. Kommt die Verbindung zum Medienserver nicht zustande, teilt ignis direkt

### efOS und Konto
- Oben rechts, in der Menüleiste von efOS und in der Statusleiste des Tablets steht bei einem Konto mit verknüpftem Mitarbeiter jetzt dessen Name mit Profilbild, im Kontomenü dazu der Dienstgrad. Ohne Verknüpfung bleibt es beim Benutzernamen

### Tablet in FiveM
- Die Anmeldeseite meldet dem Tablet im Spiel, wenn eine Anmeldung abgelehnt wurde oder die Sitzung abgelaufen ist, damit ef_bridge einen neuen Zugang holen kann. ef_bridge wertet das noch nicht aus, bis dahin ändert sich im Spiel nichts
- Ein abgelehnter Tablet-Zugang beendet keine Sitzung mehr, die noch offen ist

Dazu gehören das UI-Paket 1.12.0, der Editor 0.8.0 und training 0.4.3.

## 2026.1.20-beta

### Ausbildung
- Im Fragenpool schlägt die KI auf Wunsch neue Fragen vor. Sie schreibt nur aus dem Material, das man auswählt: Artikel, PDFs und Wissensartikel aus dem Lehrplan, weitere Artikel aus der Wissensdatenbank oder eine hochgeladene PDF. Die Vorschläge kommen ausgeschaltet und mit Quelle in den Pool und gehen erst in Prüfungen, wenn jemand sie prüft und anschaltet. Freitextfragen schlägt sie nicht vor
- Die KI läuft über die EmergencyForge-Konsole, die sie je Instanz mit einem Monatsbudget freischaltet. Bevor zum ersten Mal Material an Anthropic geht, bestätigt ein Administrator das einmal

### eNOTF
- Im Vitalwerte-Diagramm steht der Blutdruck als Spanne von systolisch bis diastolisch, alle Werte teilen sich eine Achse von 0 bis 300

## 2026.1.19-beta

Diese Version ersetzt 2026.1.18-beta. Dort hatten zwei Migrationen dieselbe Nummer, und die Datenbankmigration brach komplett ab. Wer 2026.1.18-beta schon eingespielt hat, aktualisiert direkt auf diese Version. Alles aus 2026.1.18-beta ist enthalten.

### Ausbildung
- Lerneinheiten vom Typ Text heißen jetzt Artikel und lassen sich im Editor mit Bildern, Hinweisboxen (Hinweis, Wichtig, Tipp) und YouTube- oder Vimeo-Videos schreiben. Ein Video lädt erst, wenn man auf Abspielen klickt, vorher geht nichts an YouTube oder Vimeo. Die Schreibfläche ist größer, die Leseansicht ruhiger gesetzt

### MANV
- Die Schnellsichtung auf der Patientenseite speichert jetzt über ein Formular. Ein alter oder vorab geladener Link ändert die Sichtungskategorie nicht mehr

Dazu gehören das UI-Paket 1.11.0, der Editor 0.7.0 und training 0.3.1.

## 2026.1.18-beta

### Ausbildung
- Neues Plugin Ausbildung, ab Werk an. Lehrgangsarten haben einen Lehrplan aus Modulen und Lerneinheiten (Datei, Text, Link, Wissensartikel, Termin), Voraussetzungen und eine Start- und Abschlussqualifikation. Lehrgänge haben Leitung, Ausbilder, Plätze, Anmeldung mit Warteliste und einen Status von geplant bis abgeschlossen
- Teilnehmer arbeiten ihre Einheiten ab. Ein PDF gilt als gelesen, wenn jede Seite einmal offen war. Termine stehen im Kalender, die Anwesenheit hakt sie ab
- Zu jeder Lehrgangsart gehört ein Fragenpool mit Themen, acht Fragetypen und Import und Export als CSV oder JSON. Theorieprüfungen ziehen ihre Fragen aus dem Pool und laufen mit Zeitlimit, Praxisprüfungen nutzen einen Bewertungsbogen, auf Wunsch mit zweitem Prüfer. Freitexte bewerten die Prüfer im Reiter Bewertungen
- Wer den letzten Pflichtteil besteht, hat bestanden. ignis hebt dann die Qualifikation an, stellt die Urkunde aus und meldet das Ergebnis, auf Wunsch auch mit Bekanntgabe und Folgeaufgabe. Eine Folgeaufgabe an eine Rolle bekommt jedes aktive Mitglied einzeln. Was passiert, stellt man im Reiter Abschluss der Lehrgangsart ein
- Urkunden tragen einen Prüfcode mit QR-Code. Unter `/verify` prüft jeder ohne Anmeldung, ob eine Urkunde echt ist und noch gilt, und kann sie ansehen, höchstens 20 Mal in der Stunde. Mit `training.manage` lässt sich eine Urkunde mit Begründung widerrufen, auf Wunsch samt Qualifikation oder Fachdienst
- 30 Tage vor Ablauf einer Qualifikation bekommen die Person und die Leitung einen Hinweis. Präsentationen zeigt der Betrachter, wenn `TRAINING_CONVERTER` auf LibreOffice zeigt, sonst gibt es sie zum Herunterladen
- Neu sind die Vorlagen Urkunde und Lehrgangszertifikat. Urkunden im Querformat zeigen die Fußzeile wieder vollständig

### Personal
- RD-Stufe, FW-Stufe und Fachdienste ändern sich jetzt über einen gemeinsamen Weg, jede Änderung steht gleich im Verlauf. Neu ist die Verlaufsart Ausbildung
- Plugins können eigene Karten ins Personalprofil setzen

### Dokumente
- Vorlagen und Dokumente laufen über den Editor 0.6. Vorlagen haben Fassungen: Wer eine schon benutzte Vorlage ändert, legt eine neue an. Laufende Entwürfe behalten ihren Text und zeigen einen Hinweis, wenn es eine neuere Fassung gibt
- Briefköpfe unter Einstellungen teilen Ränder, Kopf- und Fußzeilen über mehrere Vorlagen. Das neue Recht `personnel.documents.approve` regelt Felder, die nur bestimmte Personen ausfüllen dürfen
- Ausstellen schreibt einen Eintrag ins Personalprofil und benachrichtigt das verknüpfte Konto

### Adressen
- eNOTF, Firetab und die APIs nutzen englische Pfade, Ansichten, Reiter und Parameter, etwa `/enotf/monitor` statt `/enotf/schnittstelle` und `?mailbox=` statt `?postfach=`. Alte Adressen und Lesezeichen funktionieren weiter, gespeicherte Links in Benachrichtigungen und Dashboard-Kacheln stellt das Update um
- Der Klinikmonitor erreicht ignis unter der alten Adresse mit `index.php` wieder

### Tablet und efOS
- Der Wechsel der Oberfläche bleibt im Tablet jetzt auch erhalten, wenn man ihn im Kontomenü umstellt. In 2026.1.17-beta griff er dort noch nicht
- Offene Aufgaben stehen im efOS bei den Mitteilungen statt in einem eigenen Block, das klassische Dashboard behält ihn
- Der Ladebildschirm von efOS begrüßt mit dem vollen Namen

### Betrieb
- Im Container läuft der Cron in einer eigenen Schleife und hält keine Seitenaufrufe mehr auf, `CRON_LOOP=0` schaltet zurück. Ein laufender Job startet nicht doppelt
- Hub-Mitteilungen werden höchstens einmal in der Stunde abgerufen, auch wenn der Hub nicht erreichbar ist

Dazu gehören das UI-Paket 1.11.0, der Editor 0.6.1 und training 0.3.0.

## 2026.1.17-beta

### Tablet im Spiel
- Der Tablet-Login über ef_bridge funktioniert jetzt auch auf Instanzen hinter der EmergencyForge Console, die Sitzung bleibt nach der Anmeldung bestehen. Die Console braucht dafür einen Stand mit Tablet-Sitzung
- Die Console gibt die Discord-ID bei jeder Anmeldung mit, sie steht danach am Konto, sofern kein anderes aktives Konto sie schon hat. Dafür muss Discord im Konto verknüpft sein, und jeder meldet sich nach dem Update einmal neu an
- Der Wechsel der Oberfläche greift auch im Tablet

### Dokumente
- Dienstgrad und RD-Qualifikation sind auf Beförderungs-, Ernennungs- und Ausbildungsurkunden wieder Auswahllisten aus den Stammdaten
- Im Felddialog des Vorlageneditors lassen sich beide Listen als Quelle wählen, ein schon gespeicherter Wert bleibt wählbar

### efOS
- Beim Ziehen zeigen sichtbare Zonen, wo ein Fenster andockt, und jedes Fenster hat farbige Fensterknöpfe
- Ein gezogener Listeneintrag hängt als Karte am Zeiger, auf Zahlen-, Mail- und Datumsfeldern löst er keinen Fehler mehr aus

### Erscheinungsbild
- Favicons und das Zeichen in der Topbar sind jetzt ein App-Icon auf oranger Kachel, im Logo-Schriftzug folgt die Kachel weiter der Akzentfarbe
- Das Logo darf 5 MB groß sein

### Sicherheit
- `symfony/config` und `symfony/filesystem` stehen auf 7.4.23 und schließen zwei am 2026-11-04 gemeldete Sicherheitslücken

Dazu gehören das UI-Paket 1.9.2 und der Editor 0.5.3.

## 2026.1.16-beta

### Mail
- Doppelklick, Enter oder „Öffnen“ in der Vorschau holen eine Mail auf eine eigene Seite in voller Breite
- In efOS ist das ein eigenes Fenster neben dem Postfach, mehrere Mails können gleichzeitig offen sein
- Ein Klick auf eine Zeile zeigt weiter die Vorschau

### efOS
- Am Desktop lässt sich ein Link aus einem Fenster auf ein Feld in einem anderen ziehen, dann steht dort sein Name, bei einer Auswahlliste wird der passende Eintrag gewählt
- Nach fünf Minuten ohne Eingabe legt sich ein Ruhebildschirm mit Uhrzeit, Datum, neuen Mitteilungen und der Zahl im Posteingang über den Schreibtisch, eine Taste oder ein Klick holt ihn zurück
- Am Anfasser zum Vergrößern von Textfeldern steht der passende Mauszeiger

Aktualisiert sind das UI-Paket und ui-php auf 1.8.0.

## 2026.1.15-beta

### efOS: Laden
- Fenster zeigen beim Laden ein Skelett der Seite, unter der Titelleiste läuft eine dünne Linie statt den Inhalt abzudunkeln
- Beim Speichern dreht sich der Spinner nur am geklickten Knopf
- Die Widgets zeigen beim Laden Platzhalter und bei einem Fehler „Erneut laden“
- Kann ein Fenster eine Seite nicht laden, steht dort warum, mit „Erneut laden“ und „Im Browser öffnen“
- Ohne Netz lädt das Fenster von selbst neu, sobald die Verbindung zurück ist
- Fährt die Maus über ein App-Symbol im Dock, wird die Seite schon vorgeladen

### efOS: Fenster und Tablet
- Schmale Fenster ordnen Übersicht, Brotkrumen und Filter so an wie eine schmale Seite
- Auf dem Tablet geht ein Wisch vom linken Fensterrand eine Seite zurück
- Am Seitenanfang mit dem Finger nach unten ziehen lädt das Fenster neu

### Kalender
- Jede Kategorie hat eine feste Farbe, mit der neue Termine starten, etwa Schulung grün und Besprechung blau
- Wechselt die Kategorie, zieht die Farbe mit, eine selbst gewählte Farbe bleibt
- Die Kategorie-Filter tragen ihre Farbe als Punkt

Aktualisiert sind das UI-Paket und ui-php auf 1.7.0.

## 2026.1.14-beta

### efOS: Suche
- Die Suche klappt am Desktop als Glasmenü unter der Lupe in der Menüleiste auf, die Fenster dahinter bleiben sichtbar
- Neben „Alle“ stehen zwei Bereiche als Segmente, die übrigen kommen über „Mehr“
- Jeder Treffer trägt das Symbol seiner App, ohne Eingabe zeigt die Suche, was zuletzt offen war
- Auf dem Tablet ist das Suchfeld eine Kapsel oben, die Bereiche lassen sich waagrecht wischen
- In der klassischen Oberfläche sind die Bereiche runde Pillen, der orange Strich unter dem Feld ist weg

### efOS: Schreibtisch und Fenster
- Der Schreibtisch zeigt die Kennzahlen und Hinweise der Übersicht als Widgets, am Desktop und auf dem Tablet
- Apps tragen in der Menüleiste eigene Namen: Mitarbeiterübersicht, Wissensdatenbank, Antragsübersicht und Benutzerübersicht
- Neue Fenster legen sich als Treppe an und beginnen am Rand oben neu, statt sich zu stapeln
- Die Brotkrume beginnt im Fenster nicht mehr mit dem Dashboard, auf dem Tablet zeigt die Adressleiste die Seite der App im Vordergrund

### Fehler
- Seiten verschiedener Apps landen nicht mehr im selben Fenster
- In der Mitarbeiterliste ist der Name wieder ganz zu lesen
- Abschnittstitel in den Einstellungen sind auch im Desk kleiner als der Seitentitel
- Das Fahrtenbuch filtert den Zeitraum mit einer Pille wie bei Fahrzeug und Fahrttyp statt mit zwei Datumsfeldern
- Hat eine leere Liste einen Knopf in der Mitte, fehlt derselbe Knopf oben im Seitenkopf
- Ein Wechsel der Oberfläche über die Adresse bleibt nicht mehr in gespeicherten Fenstern hängen

Aktualisiert sind das UI-Paket und ui-php auf 1.6.0.

## 2026.1.13-beta

### efOS: Fenster und Rückfragen
- Kleine Rückfragen wie „Fenster schließen?“ gleiten als Blatt unter der Titelleiste aus dem Fenster, zu dem sie gehören, statt die ganze Seite abzudunkeln
- Die Titelleiste ist etwas höher, Zurück und Vor liegen in einer Pille, Neu laden, Neues Fenster und Link kopieren in einer zweiten. Auf dem Tablet sind die Knöpfe rechts in der App-Leiste genauso gruppiert
- Am Desktop gibt es Mauszeiger im Stil des Mac, auch für Text, Links, Ziehen und Größe ändern (aus apple_cursor, GPL 3.0)

### efOS: Kontrollzentrum
- „Durchscheinend“ ist ein Regler, das Glas dahinter ist stärker weichgezeichnet
- Die Module sind durchscheinende Inseln, die Regler breite Balken mit Symbol
- Darstellung und Oberfläche wählt man über kleine Vorschaubilder

### efOS: Fehler
- Klebende Teile einer Seite, etwa die Einstellungsnavigation, kleben im Fenster wieder direkt unter der Titelleiste

Aktualisiert sind das UI-Paket und ui-php auf 1.5.0.

## 2026.1.12-beta

### efOS: Mac-Look
- Ohne eigenes Hintergrundbild ist der Schreibtisch dunkel mit einem violetten Leuchten in der Mitte, darin liegt dezent das ignis-Zeichen als Glas
- Fenster haben eine dunkle Außen- und eine helle Innenkante, die Titelleiste ist heller als der Inhalt
- „Durchscheinend“ im Kontrollzentrum macht Fenster und Leisten durchlässig für den Hintergrund, der Leistungsmodus schaltet das wieder ab
- Formulare in Fenstern zeigen ihre Felder als Reihen, die Beschriftung links, alles in einer gruppierten Fläche. Ein Formular-Tab steht als Spalte in der Mitte
- Tabs sind gleich breit und liegen in einer Mulde wie in Safari

### efOS: Fehler
- Abmelden über das Menü oben rechts lädt die Anmeldeseite nicht mehr in ein Fenster, auch nicht bei abgelaufener Sitzung
- Auf dem Tablet schließt ein zweiter Tipp auf „…“ das Menü wieder, die aktuelle Ansicht trägt dort einen Haken

Aktualisiert sind das UI-Paket und ui-php auf 1.3.1.

## 2026.1.11-beta

### efOS
- Strg P druckt jetzt nur den Inhalt des vorderen Fensters, ebenso der Druck über das Browsermenü. Bisher tat das nur „Drucken …“ in der Ablage

Aktualisiert sind das UI-Paket und ui-php auf 1.2.1.

## 2026.1.10-beta

### efOS: Menüleiste und Formulare
- Die Menüleiste ist neu sortiert: Systemmenü, App, „Ablage“, „Gehe zu“ und „Fenster“. Dort liegen jetzt die Fensteraktionen mit Tastenkürzeln: Alt N für ein neues Fenster, Alt W zum Schließen, Alt Q beendet die App, Alt ← und Alt → blättern zurück und vor. „Drucken …“ druckt nur den Inhalt des vorderen Fensters
- „Über efOS“ zeigt Hülle und ignis zusammen in einem Fenster
- Mission Control heißt jetzt „Fensterübersicht“ (F3), Schreibtisch zeigen heißt „Schreibtisch freiräumen“ (Umschalt F3). Die Glocke öffnet die Mitteilungszentrale
- Rechtsklick in einem Fenster öffnet das Menü von efOS, in Eingabefeldern mit Rückgängig, Ausschneiden, Kopieren und Einfügen. Mit Umschalt kommt das Browsermenü
- Formulare, die bisher von rechts hereinfuhren, öffnen im Desktop und im Tablet als Tab im Fenster, aus dem sie kommen. Mehrere können gleichzeitig offen sein, ein Punkt am Tab zeigt ungespeicherte Eingaben
- Mitarbeiter, Fahrzeug und Mangel lassen sich aus „Ablage“ in einer Zeile anlegen. Was zu einer Auswahl passt, etwa Dienstgrad, Fahrzeug oder Kategorie, wird erkannt, der Rest ist Name oder Titel. Enter legt an und öffnet das Formular nur, wenn noch etwas fehlt, Umschalt Enter öffnet es vorausgefüllt

Aktualisiert sind das UI-Paket und ui-php auf 1.2.0.

## 2026.1.9-beta

### efOS: ignis als Desktop und Tablet
- ignis lässt sich jetzt auch als Desktop oder als Tablet bedienen, im Benutzermenü unter „Oberfläche“. Die Wahl gilt für dieses Gerät, „Klassisch“ bleibt die Vorgabe. „Automatisch“ wählt je nach Bildschirm zwischen Desktop und Tablet
- Im Desktop werden die Bereiche zu Apps im Dock, jede Seite öffnet in einem eigenen Fenster. Fenster lassen sich verschieben, an allen Kanten in der Größe ändern, an den Rand ziehen für Hälften und Viertel, ablegen und mit Mission Control (F3) überblicken. Links innerhalb eines Fensters bleiben im Fenster, Formulare und Drawer funktionieren wie gewohnt
- Im Tablet steht ein Startbildschirm mit allen Apps, jede App läuft im Vollbild. Zwei Apps nebeneinander, Slide Over, Wischen an der Home-Leiste zum Wechseln und Zurück zum Start sind dabei. Mit `?ui=tablet` in der Adresse stellt ef_bridge das Tablet beim Öffnen gleich ein
- Benachrichtigungen erscheinen als Banner oben rechts und gestapelt nach App in der Mitteilungszentrale (Klick auf Uhr oder Glocke). „Nicht stören“ hält die Banner zurück
- Das Kontrollzentrum in der Menüleiste stellt Darstellung, Dichte, Oberfläche, Dockgröße und Vergrößerung ein und legt fest, was die vier Bildschirmecken auslösen
- eNOTF und fireTab stehen im Dock, öffnen aber weiter ihre eigene Oberfläche
- Seiten, deren Skripte nur einmal im Dokument laufen dürfen, öffnen im Desktop höchstens ein Fenster und holen dieses nach vorn

Aktualisiert sind das UI-Paket auf 1.1.0, das Editor-Paket auf 0.5.2 und das Listen-Paket auf 0.1.1. Neu dabei ist ui-php 1.1.0.

## 2026.1.8-beta

### Einstellungen
- Auf jeder Einstellungsseite zeigt die Seitenleiste die Bereiche der Einstellungen, ganz oben „Zurück“ und „Übersicht“. Von einem Bereich zum nächsten geht es direkt, ohne Umweg über die Übersicht
- Updates, Plugins, Leistung, Telemetrie, Logs und Cronjobs stehen als Gruppe „Wartung“ in der Seitenleiste und auf der Übersicht. Die zweite Reiterleiste unter „Wartung und Diagnose“ entfällt
- Die Suche (Strg K) findet einzelne Felder der System-Konfiguration, etwa die Hauptfarbe, und springt direkt hin, auch in einen gerade zugeklappten Abschnitt

## 2026.1.7

Fasst die Betas 2026.1.2 bis 2026.1.7 für alle zusammen, die bei 2026.1.1 stehen.

### Sicherheit
- Das Docker-Image läuft auf PHP 8.3.36. Es schließt CVE-2026-109618 und CVE-2026-109619, zwei kritische Lücken in PHP, über die ein Angreifer ohne Anmeldung Code auf dem Server ausführen kann. Wer das Image mit `:latest` betreibt, bekommt den Fix mit diesem Release
- Wer ignis auf eigenem Webspace betreibt, braucht PHP 8.3.36, 8.4.27 oder 8.5.12 oder das gepatchte Paket seiner Distribution. Das aktualisiert der Hoster, nicht ignis

### Atemschutzüberwachung im fireTab
- Neu als Reiter „Atemschutz“ im Einsatz, eine Zeile je Trupp mit Einsatzzeit, Rest bis zum Rückzug, niedrigstem Druck, Ort und nächster Abfrage. Die Farbe zeigt den Zustand: grün unter Atemschutz, orange bei fälliger Abfrage, rot unter dem Rückzugsdruck, blau auf dem Rückweg
- Rückzugsdruck nach FwDV 7, maßgeblich ist die Person mit dem niedrigsten Druck. Die Abfragen nach 1/3 und 2/3 der erwarteten Einsatzzeit werden angezeigt und mit Uhrzeit festgehalten, „Aktion“ zählt bis zur nächsten herunter und öffnet sie per Tipp
- Druck je Person über einen Zahlenblock, Schnellstart für Angriffs- und Sicherheitstrupp. Das Zahnrad öffnet ein Seitenfenster mit Druckverlauf, Rückzugsrechnung und dem Ablauf, in dem sich jeder Eintrag einzeln zurücknehmen lässt
- MAYDAY oben und in jedem Trupp. Die Notfallmeldung schlägt den bereiten Sicherheitstrupp vor, die Zeile zeigt danach die Minuten seit dem Notruf
- Alle Tablets eines Einsatzes sehen denselben Stand. Ohne Verbindung warten Meldungen auf dem Tablet und gehen raus, sobald das Netz zurück ist
- Neue Einstellungen unter fireTab: Normalverbrauch des Pressluftatmers (Vorgabe 10 bar/min) und Fülldruck (Vorgabe 300 bar)
- Der Einsatzbericht listet die Registrierung je Trupp. Alte Protokolle bleiben lesbar, der Menüpunkt „AS-Überwachung“ entfällt

### fireTab
- Das Menü liegt auf allen fireTab-Seiten hinter dem Knopf oben links und klappt über dem Inhalt aus

### eNOTF
- Vor der PIN-Sperre wird gespeichert, was gerade eingetippt ist. Nach der PIN geht es zurück auf dieselbe Seite, und wer lange in einem Feld schreibt, wird beim nächsten Klick nicht mehr gesperrt
- Stellt ein gemeldeter Defekt das Fahrzeug außer Dienst, endet die Anmeldung mit einem Hinweis statt mit „Fahrzeug nicht gefunden“
- Die Druckansicht passt wieder auf die Seite und öffnet im selben Tab

### Tablet in FiveM
- Im Tablet greifen die Breakpoints wieder, das eNOTF-Seitenmenü steht links neben dem Inhalt. FiveM zeigt Seiten mit Chromium 103, das die neue Schreibweise der Media Queries übersprungen hat
- Läuft ignis als DUI auf dem Tablet-Modell, nimmt es Tastatureingaben von ef_bridge an. Dafür braucht es ef_bridge mit DUI-Tablet, das ist noch nicht veröffentlicht

### Dashboard
- Die Ankündigungen kommen aus dem Blog auf emergencyforge.de, das Forum ist abgeschaltet. Der Knopf heißt „Alle im Blog“, Installationen mit der alten Forenadresse laden weiter

### Dokumente und Editor
- Auf den Lehrgangszertifikaten wählt man den Lehrgang wieder aus einer Liste, die männliche oder weibliche Form richtet sich nach dem Mitarbeiter. Vorlagen, deren Feld schon eine eigene Liste hat, bleiben unverändert

### Behoben
- Auswahllisten in fireTab, eNOTF und MANV-Board zeigten an jeder Option einen Haken
- Nach dem Hochladen eines Logos schrieb Speichern in der Konfiguration den alten Pfad zurück, und ein ersetztes Logo mit gleichem Dateinamen kam weiter aus dem Browser-Cache
- Updates überschrieben Logos und Dienstgradabzeichen, die unter den mitgelieferten Dateinamen in `public/assets/img` ausgetauscht worden waren

## 2026.1.7-beta

### Sicherheit
- Das Docker-Image läuft jetzt auf PHP 8.3.36, das die beiden kritischen Lücken CVE-2026-109618 und CVE-2026-109619 schließt. Die Notmaßnahmen aus 2026.1.6-beta fallen weg: PHP hat wieder 256 MB Speicher pro Anfrage, Uploads und Plugin-ZIPs gehen wieder bis 50 MB. Der Upload-Fortschritt in der Sitzung bleibt aus, ignis braucht ihn nicht
- Wer ignis auf eigenem Webspace betreibt und noch nicht aktualisiert hat: PHP 8.3.36, 8.4.27 oder 8.5.12, oder das gepatchte Paket der Distribution

## 2026.1.6-beta

### Sicherheit
- PHP hat am 21. Oktober zwei kritische Lücken geschlossen (CVE-2026-109618 und CVE-2026-109619), über die ein Angreifer ohne Anmeldung Code auf dem Server ausführen kann. Das Docker-Image läuft mit Apache und mod_php, also in der Variante, die PHP für am stärksten gefährdet hält. Das gepatchte Basis-Image mit PHP 8.3.36 gibt es auf Docker Hub noch nicht, deshalb setzt dieses Image die Gegenmaßnahmen aus dem PHP-Advisory: kein Speicherlimit für PHP, Upload-Fortschritt in der Sitzung aus, Uploads bis 30 MB, auch für Plugin-ZIPs. Das senkt das Risiko, beseitigt es aber nicht. Sobald das Basis-Image da ist, folgt ein Release mit PHP 8.3.36
- Wer ignis auf eigenem Webspace betreibt, braucht PHP 8.3.36, 8.4.27 oder 8.5.12 oder das gepatchte Paket seiner Distribution. Das aktualisiert der Hoster, nicht ignis

### Dashboard
- Die Ankündigungen kommen aus dem Blog auf emergencyforge.de, das Forum ist abgeschaltet. Der Knopf heißt „Alle im Blog“. Installationen mit der alten Forenadresse laden weiter, weil das Forum dorthin umleitet

### Dokumente und Editor
- Auf den Lehrgangszertifikaten wählt man den Lehrgang wieder aus einer Liste, die männliche oder weibliche Form richtet sich nach dem Mitarbeiter. Vorlagen, deren Feld schon eine eigene Liste hat, bleiben unverändert. Im Vorlagen-Editor lassen sich Optionen mit ihren drei Formen anlegen und entfernen

### Behoben
- Nach dem Hochladen eines Logos schrieb Speichern in der Konfiguration den alten Pfad zurück
- Ein ersetztes Logo mit gleichem Dateinamen kam weiter aus dem Browser-Cache
- Updates überschrieben Logos und Dienstgradabzeichen, die unter den mitgelieferten Dateinamen in `public/assets/img` ausgetauscht worden waren

## 2026.1.5-beta

### fireTab
- Das Menü liegt auf allen fireTab-Seiten hinter dem Knopf oben links und klappt über dem Inhalt aus. Ein Klick daneben oder Escape schließt es

### Atemschutzüberwachung
- Bei MAYDAY zeigt die Spalte „Aktion“ die Minuten seit dem Notruf und öffnet per Tipp die Notfallmeldung. Unter dem Ort stehen die Angaben aus der Meldung, die fällige Druckabfrage blinkt so lange nicht
- Statt „unter Rückzugsdruck“ steht in der Zeile zum Beispiel „Rückzug fällig, spätestens bei 160 bar“. Hat der Hinweg mehr als die halbe Flasche gekostet, nennt die Zeile diesen Verbrauch
- Am Ziel zeigt die Zeile gleich, bei welchem Druck der Rückzug fällig wird. Die Hilfe erklärt den Rückzugsdruck mit einem Rechenbeispiel

### Behoben
- Das Seitenfenster eines Trupps blieb nach dem Schließen stehen und reagierte nicht mehr

## 2026.1.4-beta

### Atemschutzüberwachung im fireTab
- Die Zeilenliste ist neu gestaltet: große Minutenzahlen mit gedrehter Einheit, beim Druck eine Leiste mit dem Anteil am Fülldruck. Eine weiße Marke unter der Leiste zeigt den Rückzugsdruck
- Neue Farben: grün unter Atemschutz, orange bei fälliger Abfrage oder über der erwarteten Zeit, rot unter dem Rückzugsdruck, blau auf dem Rückweg, grau vor dem Anschließen
- „Rest“ ist immer eine Zahl, die Minuten bis zum Rückzug. Vor dem Ziel rechnet die Uhr, danach zusätzlich der Druck, es gilt der kleinere Wert. Ein Symbol zeigt, woher die Zahl kommt
- „Aktion“ zählt bis zur nächsten Druckabfrage herunter und öffnet sie per Tipp. Sind beide Abfragen erledigt, steht dort die Zeit seit der letzten Meldung, auf dem Rückweg die Zeit seit dem Rückzug
- Werte, die es noch nicht gibt, stehen als „--“ da, etwa die Einsatzzeit des bereiten Sicherheitstrupps
- Ein Tipp auf den Spaltenkopf sortiert die Trupps, erledigte bleiben unten
- Das Zahnrad öffnet ein Seitenfenster mit dem nächsten Schritt, Kacheln für alle Aktionen, dem Druckverlauf je Person und der Rückzugsrechnung in Worten. Im Ablauf lässt sich jeder Eintrag einzeln zurücknehmen
- Das Fragezeichen oben erklärt die Bedienung
- Im Reiter „Atemschutz“ klappt die fireTab-Leiste über einen Menüknopf oben links aus, die Trupps haben die volle Breite
- Auf dem Rückweg kommen keine Hinweise nach 1/3 und 2/3 mehr

## 2026.1.3-beta

### Atemschutzüberwachung im fireTab
- Neu als Reiter „Atemschutz“ im Einsatz: eine Zeile je Trupp mit Einsatzzeit, Rest bis zum Rückzug, niedrigstem Druck, Ort und nächster Abfrage. Die Farbe der Zeile zeigt den Zustand, gelb bei fälliger Abfrage, rot unter dem Rückzugsdruck, blau für den bereiten Sicherheitstrupp
- Rückzugsdruck nach FwDV 7: doppelt so viel Luft wie für den Hinweg, maßgeblich ist die Person mit dem niedrigsten Druck. Die Abfragen nach 1/3 und 2/3 der erwarteten Einsatzzeit werden angezeigt und mit Uhrzeit festgehalten
- Druck je Person über einen Zahlenblock, Schnellstart für Angriffstrupp und Sicherheitstrupp, Ablauf und Korrekturen je Trupp im Seitenfenster
- MAYDAY oben mit Auswahl des betroffenen Trupps, dazu in jedem Trupp. Die Notfallmeldung schlägt den bereiten Sicherheitstrupp vor und setzt ihn mit einem Tipp ein
- Alle Tablets eines Einsatzes sehen denselben Stand. Ohne Verbindung warten Meldungen auf dem Tablet und gehen raus, sobald das Netz zurück ist
- Neue Einstellungen unter fireTab: Normalverbrauch des Pressluftatmers (Vorgabe 10 bar/min) und Fülldruck (Vorgabe 300 bar), passend zum PA-Skript des Servers
- Der Einsatzbericht listet die Registrierung je Trupp. Alte Protokolle bleiben dort lesbar, der bisherige Menüpunkt „AS-Überwachung“ entfällt

### eNOTF
- Vor der PIN-Sperre wird gespeichert, was gerade eingetippt ist, etwa der Anamnesetext. Nach der PIN geht es zurück auf dieselbe Seite
- Wer lange in einem Feld schreibt, wird beim nächsten Klick nicht mehr gesperrt
- Stellt ein gemeldeter Defekt das Fahrzeug außer Dienst, endet die Anmeldung darauf mit einem Hinweis, statt „Fahrzeug nicht gefunden“ zu zeigen
- Die Druckansicht passt wieder auf die Seite und öffnet im selben Tab

### Behoben
- Auswahllisten in fireTab, eNOTF und MANV-Board zeigten an jeder Option einen Haken

## 2026.1.2-beta

### Tablet in FiveM
- Im Tablet greifen die Breakpoints wieder, das eNOTF-Seitenmenü steht links neben dem Inhalt statt über volle Breite darüber. FiveM zeigt Seiten mit Chromium 103, und das hat die neue Schreibweise der Media Queries im CSS übersprungen
- Läuft ignis als DUI auf dem Tablet-Modell, nimmt es Tastatureingaben von ef_bridge an. Dafür braucht es ef_bridge mit DUI-Tablet, das ist noch nicht veröffentlicht

## 2026.1.1

### fireTab
- Die Lagekarte wechselt zwischen Atlas, Satellit, Hybrid, Straßen und Gelände, der Browser merkt sich die Wahl
- Die vier neuen Karten stammen von gtadb.org (CC BY 4.0) und liegen genau auf der Atlas-Karte, Marker und Zonen passen auf jede
- Das Update wird durch die Kartenkacheln rund 29 MB größer

### eNOTF
- „Art ändern“ zeigt Notfall- und Notarztprotokoll als Kacheln wie beim Anlegen, die aktuelle Art ist markiert. Schließen über X oder die aktuelle Art
- Teilen: Gibt es kein anderes aktives Rettungsdienst-Fahrzeug, steht dort ein Hinweis statt einer leeren Auswahl
- Teilen: Der Platzhalter steht nicht mehr in der Fahrzeugliste, „Teilen“ ist sichtbar gesperrt, bis ein Fahrzeug gewählt ist
- Maßnahmen, Zugang: PVK und intraossär öffnen erst die Liste der Orte statt gleich Handrücken oder Tibia proximal

### Behoben
- Gesperrte Knöpfe in Dialogen sahen in eNOTF und fireTab aus wie klickbare

## 2026.1.0

Die erste stabile Version seit 1.2.0. Sie fasst alles aus den Betas 2026.0.1 bis 2026.0.42 zusammen.

### Neue Oberfläche
- Kopfzeile mit Suche und Glocke, gruppierte Seitenleiste zum Einklappen, der Inhalt liegt als helle Fläche darauf
- Look „Funke“: kühles Grau, runde Ecken, Farbe nur für Daten, Status und die Hauptaktion einer Seite
- Hell, dunkel oder wie das System, je Konto wählbar, eine eigene Hauptfarbe färbt Knöpfe und Fokus
- Formulare zum Anlegen öffnen sich im Seitenfenster, das sich auf volle Breite vergrößern lässt
- Eigene Auswahl-, Datums-, Zeit- und Farbfelder statt der Steuerelemente des Browsers
- Neue Anmeldeseite, neue Fehlerseiten, neue ignis-Marke
- eNOTF-Protokollseiten und fireTab-App auf dem Tablet sehen bewusst aus wie vorher

### Dashboard
- Kacheln für Einsätze heute, einsatzbereite Fahrzeuge und offene eNOTF-Protokolle
- Kurven für Einsätze je Stunde und Tag, Fahrzeuge mit Status, Hinweise zu offenen Aufgaben
- Eigene Dokumente, Anträge und Protokolle zeigen die fünf neuesten, „Alle anzeigen“ führt auf die ganze Liste
- Ankündigungen aus dem Forum statt des Blogs
- Einrichtungsliste für neue Installationen

### Suche und Listen
- Strg K sucht über Mitarbeiter, Fahrzeuge, Dokumente, Mängel, Vorlagen und Mails, auch mit Tippfehlern
- Benachrichtigungen sammelt die Glocke oben rechts
- Alle Listen suchen, sortieren und blättern auf dem Server, jetzt auch die eNOTF-Einstellungen
- Filter als Knöpfe mit ihrem Wert und der Anzahl der Einträge
- Fahrzeugliste mit Vorschau und Mehrfachauswahl, etwa für den FMS-Status

### Module und Plugins
- Fahrtenbuch, Anträge, Kalender und Mail sind Module zum Ein- und Ausschalten
- Fest dabei bleiben Personal, Benutzer, Dokumente und Fahrzeuge
- Modulauswahl beim ersten Start, die Seite Einstellungen → System → Module zeigt Abhängigkeiten
- Plugins per ZIP hochladen, vor jeder Installation eine Bestätigungsseite mit Herausgeber, Quelle, Prüfsumme und Berechtigungen

### Internes Mailsystem
- Postfach für jeden Mitarbeiter mit Ordnern, Entwürfen, Anhängen, CC und BCC, nach außen geht nichts
- Verteiler als feste Liste oder als Regel nach Rolle, Dienstgrad, Qualifikation oder Fachdienst
- Gruppenpostfächer für Wachen, Abteilungen und Teams
- Signaturen aus dem Mitarbeiterprofil, mit Platzhaltern und Dienstgradabzeichen

### Dokumente und Editor
- Neuer Editor für Dokumente, Vorlagen, Mails, Signaturen und die Wissensdatenbank
- Gesperrte Abschnitte und Platzhalter für Mitarbeiter, Aussteller und Absender
- „Noch offen“ zeigt vor dem Ausstellen leere Pflichtfelder und Platzhalter
- Wissensdatenbank mit Bildern
- Lehrgänge als Feldoptionen an der Zertifikatsvorlage

### eNOTF
- Das neue eNOTF ersetzt das alte ganz, unter derselben Adresse `/enotf/` und mit denselben Daten
- Alte Protokoll-Links aus Benachrichtigungen, Discord und Lesezeichen führen auf die neue Seite
- Neu: Allgemeinzustand vor dem Ereignis und Reanimation im Abschluss
- Prüfliste, QM und Benachrichtigungen öffnen das Protokoll schreibgeschützt, ohne Fahrzeuganmeldung
- Wer als Besatzung im Protokoll steht, öffnet es vom Dashboard aus schreibgeschützt
- Klinikcode direkt aus dem Abschluss, auch nach der Freigabe
- Die Prüfliste blättert, sucht und sortiert auf dem Server, der QM-Dialog speichert wieder
- Ohne ignis-Konto bedienbar, solange „Nur mit ignis-Konto“ aus ist
- Sperre mit PIN von 2 bis 60 Minuten einstellbar

### Discord und Einladungen
- Eigener Discord-Bot, Benachrichtigungen als Direktnachricht, je Konto abschaltbar
- „Einladen“ im Mitarbeiterprofil mit einem Klick, auf Wunsch per Discord
- Konto und Mitarbeiter fest verknüpft, aus Registrierungscodes wurden Einladungen
- Discord-Webhooks zu Protokollen und Voranmeldungen kommen wieder an

### Mitarbeiter und Fahrzeuge
- Titel wie Dr. oder Prof. in Akte, Signaturen, Dokumenten und als Absender
- Dienstgradabzeichen vor jedem Dienstgrad
- Feste Stationierung am Fahrzeug, eigene Fahrzeugseite mit Aktivität aus dem Audit-Log
- Einstellungen neu geordnet, mit Suchfeld und Hinweisen zu fehlenden Werten

### Tablet
- Die FiveM-Ressource heißt jetzt ef_bridge
- Anmeldung ohne Discord-OAuth über einen Einmal-Token vom Spielserver
- Die eNOTF-Abrechnung aus dem Spiel funktioniert wieder

### Installation und Betrieb
- Docker offiziell unterstützt, mit Image und docker-compose.prod.yml
- Neue INSTALL.md für Webspace, eigenen Server und Docker
- Überarbeiteter Installationsassistent ohne Composer
- Zentrale Anmeldung „Mit Sync anmelden“ für EmergencyForge-Instanzen
- `/api/health` meldet auch, wenn `storage/` nicht beschreibbar ist

### Fehlerbehebungen
- Rollen lassen sich wieder speichern, alte Adressen führen wieder ans Ziel
- Cron-Jobs laufen im Docker-Image
- Ein- oder ausgeschaltete Plugins wirken ohne Neustart des Containers
- Kalender, Uhrzeiten im Posteingang und das Lexikon der Wissensdatenbank funktionieren wieder
- Die Charakter-ID bleibt beim Bearbeiten des Profils erhalten
- Der Updater meldet, wenn er die Version nicht schreiben kann
- Die Klinik-Voranmeldung sagt, warum sie abgelehnt wurde
- Zugangscodes für Krankenhäuser lassen sich wieder erzeugen
- Fehlgeschlagene Jobs lassen sich im Fehlerprotokoll wieder neu starten und löschen
- Fehlermeldungen in Formularen kommen auf Deutsch statt Englisch
- Viele Darstellungsfehler am Handy

### Sicherheit
- Löschen und Deaktivieren nur über ein Formular mit Rückfrage und Sicherheitstoken
- Alle schreibenden Aktionen sind gegen untergeschobene Anfragen geschützt
- Alle Formulare prüfen ihre Eingaben auf dem Server und weisen unbekannte oder falsche Werte ab
- Im eNOTF sieht eine Crew nur die Protokolle ihres Fahrzeugs
- Die Wissensdatenbank filtert Artikel beim Speichern und Anzeigen
- Konten ohne Discord-ID sahen auf der Startseite Dokumente anderer, das ist behoben

### Hinweise zum Update
- ignis braucht PHP 8.3 oder 8.4
- Das Webroot gehört auf `public/`, sonst leitet die `.htaccess` im Hauptordner weiter
- Docker: `IMAGE_TAG` leer lassen für die neueste stabile Version oder eine feste Version eintragen
- `storage/private/secret.key`, den Schlüssel des Discord-Bots, ins Backup aufnehmen oder `APP_KEY` setzen
- Hinter einem Reverse Proxy `X-Forwarded-Host` weitergeben oder `DISCORD_REDIRECT_URI` setzen
- Plugins mit eigenem CSS auf die neuen Klassennamen umstellen
- Das Modul „eNOTF v2“ verschwindet, sein Inhalt steckt jetzt in „eNOTF“

## 2026.0.42-beta

Die Discord-Webhooks zu freigegebenen eNOTF- und fireTab-Protokollen und zu Voranmeldungen gehen wieder raus. Seit April blieben sie in der Warteschlange liegen, weil der Cronjob „queue.work“ nur die Standard-Warteschlange abgearbeitet hat. Jetzt nimmt er auch die Warteschlange der Benachrichtigungen mit.

Damit nach dem Update nicht monatealte Meldungen auf einmal in euren Discord-Kanälen landen, verwirft die Aktualisierung alle liegengebliebenen Webhooks, die älter als eine Stunde sind.

## 2026.0.41-beta

ignis bringt einen eigenen Discord-Bot mit. Eingerichtet wird er unter Einstellungen → System → Discord-Bot: Token aus dem Discord Developer Portal eintragen, Name und Profilbild festlegen, die Seite schickt beides direkt an Discord. Über „Zum Server hinzufügen“ holt ihr den Bot auf euren Server, eine Testnachricht an dich zeigt, ob alles passt. Das Token liegt verschlüsselt in der Datenbank. Den Schlüssel legt ignis beim ersten Mal unter storage/private/secret.key an, er gehört ins Backup; wer möchte, setzt ihn stattdessen als APP_KEY in der .env.

Der Bot schickt Benachrichtigungen zusätzlich als Direktnachricht, voreingestellt neue Mails und Systemmeldungen; welche Arten, legt ihr auf derselben Seite fest. Erreicht wird jedes Konto mit einer Discord-ID am Konto oder am verknüpften Mitarbeiter, sofern es einen Server mit dem Bot teilt. Wer keine Direktnachrichten will, schaltet sie im Kontomenü oben rechts ab.

Im Mitarbeiterprofil erstellt „Einladen“ mit einem Klick die Einladung, kopiert den Link und zeigt danach „Einladung ausstehend“ mit „Link kopieren“, auch nach dem Neuladen. Ein zweiter Klick liefert die offene Einladung statt einer neuen. Hat der Mitarbeiter eine Discord-ID und läuft der Bot, schickt „Per Discord einladen“ den Link direkt als Direktnachricht. Einladen geht jetzt auch bei offener Registrierung: das neue Konto wird dann gleich mit dem Mitarbeiter verknüpft.

Auf der Modulseite tragen beide Kacheln ihre Abhängigkeit, etwa „Braucht eNOTF“ bei eNOTF v2 und „Gebraucht von eNOTF v2“ bei eNOTF. Schaltet ein Schalter einen anderen mit, steht in der Leiste unten, welchen und warum.

## 2026.0.40-beta

Die Seite Einstellungen → System → Module zeigt die Module als Kacheln, je nach Bildschirmbreite bis zu drei nebeneinander, mit dem Schalter oben rechts. Vorher stand jedes Modul in einer eigenen Zeile über die ganze Breite und ließ viel Platz leer.

## 2026.0.39-beta

Anträge und Kalender sind jetzt Plugins und lassen sich einzeln abschalten. Fest dabei bleiben Personal, Benutzer, Dokumente und Fahrzeuge. Beide Module werden mitgeliefert und sind eingeschaltet; Einträge, Rechte und die Plätze in der Seitenleiste bleiben wie bisher. Ist der Kalender aus, verschwinden seine Hinweise in den Urlaubsanträgen, sind die Anträge aus, fehlen sie auf dem Dashboard und in den offenen Aufgaben. Genehmigte Urlaubsanträge erscheinen weiter als Abwesenheit im Kalender, solange beide an sind.

Unter Einstellungen → System → Module steht jetzt, welche Module ihr benutzt: eNOTF, eNOTF v2, fireTab, MANV-Board und Fahrtenbuch für den Einsatz, Anträge, Kalender, Mail und Wissensdatenbank für die Verwaltung, jedes mit einem Schalter. Bei einer neuen Installation ist „Module auswählen“ der erste Schritt der Einrichtung auf dem Dashboard. Installationen, die schon Mitarbeiter haben, sehen den Schritt nicht.

Wer ignis über die eingebaute Aktualisierung einspielt, bekommt die alten Dateien von Anträgen und Kalender aus dem Kern entfernt.

## 2026.0.38-beta

Das Fahrtenbuch ist jetzt ein Plugin und lässt sich unter Einstellungen → System → Plugins abschalten. Es wird mitgeliefert und ist eingeschaltet, Einträge, Rechte und der Platz unter „Fahrzeuge“ in der Seitenleiste bleiben wie bisher. Ist es aus, verschwindet der Fahrtenbuch-Link im eNOTF und in fireTab, beide laufen ohne es weiter.

Wer ignis über die eingebaute Aktualisierung einspielt, bekommt die alten Dateien des Fahrtenbuchs aus dem Kern entfernt.

## 2026.0.37-beta

In Signaturen fällt eine Zeile ohne Wert jetzt auch dann weg, wenn die Platzhalter mit Umschalt+Enter untereinander in einem Absatz stehen. Bisher blieb dort eine Leerzeile, etwa zwischen Dienstgrad und Organisation, wenn jemand keine Position hat. Die Vorschau unter dem Editor zeigt es genauso.

In Formularen im Seitenfenster steht „Ungespeicherte Änderungen“ jetzt auf einer Linie mit den Knöpfen und ist gelb. Scheitert das Speichern, steht dort rot „Nicht gespeichert“, nach dem Speichern grün „Gespeichert“.

Aktualisiert ist das UI-Paket auf 0.9.2.

## 2026.0.36-beta

Wie lange das eNOTF ohne Eingabe offen bleibt, lässt sich jetzt einstellen. Unter Einstellungen → System → eNOTF steht bei „Sperren nach“ eine Auswahl von 2 bis 60 Minuten, vorher waren es fest fünf. Das Feld erscheint nur, solange „PIN abfragen“ an ist. Die Warnung kommt weiterhin eine Minute vor der Sperre.

Ein deaktiviertes oder gelöschtes Konto ist beim nächsten Seitenaufruf abgemeldet. Bisher blieb ein deaktiviertes Konto mit allen Rechten angemeldet, bis es sich selbst abmeldete oder die Sitzung ablief, und ein gelöschtes kam weiter auf Seiten, die nur eine Anmeldung verlangen. Eine eNOTF- oder FireTab-Anmeldung im selben Browser bleibt bestehen. Verliert ein Konto seine Rolle, verschwinden auch Rollenname und Rang aus der Sitzung, und ein geänderter Benutzername kommt ohne neue Anmeldung an.

## 2026.0.35-beta

Rollen lassen sich wieder anlegen, bearbeiten und löschen. Seit der Umstellung auf englische Adressen im Mai endete jedes Speichern auf „Seite nicht gefunden“, auch wenn die Änderung gespeichert war. Dieselbe Ursache hatten weitere Fehler: Speichern im FireTab-Fahrtenbuch endete ebenso auf dieser Fehlerseite, die alte Zielverwaltung im eNOTF und der Hinweis für Konten ohne Adminrecht in den eNOTF-Einstellungen führten ins Leere, und Aufrufe von außen auf alte Adressen mit .php, etwa von älteren ignisTab-Versionen, kamen nicht mehr an. Im eNOTF fragt die Übersicht wieder nach Anfragen zum Teilen von Protokollen, nach „Alle löschen“ und beim Abmelden aus der Klinikansicht bleibt man auf der Seite statt auf dem Dashboard zu landen, und der Schnelllink „Fahrzeuginfo“ funktioniert auch im eNOTF v2.

Plugins lassen sich als ZIP auf die Plugin-Seite ziehen. Vor jeder Installation, jedem Update und jedem Upload steht eine Bestätigungsseite mit Herausgeber, Quelle, Prüfsumme, Abhängigkeiten und Berechtigungen. Bei Uploads und Plugins, die nicht offiziell sind, muss der Admin bestätigen, dass der Code mit vollen Serverrechten läuft. Installation, Update, Entfernen und Ein- oder Ausschalten stehen im Audit-Log. Im Katalog erscheinen die mitgelieferten Module als „Mitgeliefert“ statt mit „SHA256 fehlt“.

Gruppenpostfächer gehören einer Wache, Abteilung oder einem Team. Alle Mitglieder sehen dieselben Ordner, denselben Lesestand und dieselben Entwürfe und schreiben unter der Adresse der Gruppe; in gesendeten Mails steht, wer geschrieben hat. Mitglieder trägt ein anderer Mail-Admin ein, niemand sich selbst. Wer mehrere Postfächer lesen darf, wechselt oben in Mail zwischen ihnen. Eigene Signaturen können jetzt Platzhalter wie Name, Dienstgrad oder Postfachname enthalten und haben einen Editor mit Vorschau.

Dokumente zeigen über der Seite unter „Noch offen“ die leeren Pflichtfelder und die Platzhalter ohne Wert, ein Klick springt hin. Wer trotzdem ausstellt, wird vorher gefragt; leere Platzhalter bleiben im PDF leer statt als {{name}} zu erscheinen. Gesperrte Abschnitte stehen im Editor ohne Rahmen da, Platzhalter mit ihrem Wert, und ein Schalter zeigt die Vorschau.

Die FiveM-Ressource heißt jetzt ef_bridge statt ignisTab. Die Tablet-Anmeldung steht im Audit-Log als „Anmeldung über ef_bridge“.

Der Eintrag „Posteingang“ ist aus der Seitenleiste verschwunden, die Glocke oben zeigt dasselbe. In den Reanimationsdetails im eNOTF ist „erfolglos“ ein direkter Schalter statt eines Links auf eine eigene Spalte.

Aktualisiert ist das Editor-Paket auf 0.5.0.

## 2026.0.34-beta

Filter über den Listen stehen als kompakte Knöpfe mit ihrem Wert, etwa „Dienstgrad Alle“. Eine Auswahl filtert sofort, ein gesetzter Filter ist hervorgehoben. Das gilt für die Mitarbeiter, das Audit Log, die Defekt-Meldungen und das Fahrtenbuch. Im Fahrtenbuch bleibt der Knopf „Filtern“, weil sich der Zeitraum sonst nicht übernehmen lässt.

Mitarbeiter und Benutzer zeigen den Namen mit den Initialen davor. Unter den Listen steht „26 bis 50 von 60 Mitarbeitern“, die aktuelle Seite ist grau statt orange hervorgehoben, und auch der Pfeil der sortierten Spalte ist nicht mehr orange.

Auf dem Dashboard heißen die Links zu den vollen Listen einheitlich „Alle anzeigen“, ebenso bei den offenen Mängeln in der Fahrzeugvorschau. Lange Hinweislisten scrollen in ihrem Kasten und blenden unten aus, solange weitere folgen. Die Kachel „Fahrzeuge einsatzbereit“ trägt ihr Symbol vor der Beschriftung. In der eingeklappten Seitenleiste trennt eine kurze Linie die Gruppen.

Aktualisiert ist das UI-Paket auf 0.9.1, neu dabei ist das Listen-Paket list-query 0.1.0.

## 2026.0.33-beta

Mitarbeiter können einen Titel wie „Dr.“ oder „Prof.“ tragen. Die Auswahl pflegt der Admin unter Einstellungen, Personal, Titel, mitgeliefert sind Dr., Dr. med., Prof. und Prof. Dr. Gesetzt wird der Titel beim Anlegen oder in der Personalakte. Er steht dann im Kopf der Akte, in Mail-Signaturen, in Dokumenten („Sehr geehrter Herr Dr. Max Muster“) und im Absendernamen. Listen, Suche und die Mail-Adresse bleiben ohne Titel. Ein Titel, den noch jemand trägt, lässt sich nicht löschen.

## 2026.0.32-beta

Die Charakter-ID eines Mitarbeiters bleibt beim Bearbeiten des Profils erhalten. Bisher löschte jede Änderung im Profil und jedes Speichern der Qualifikationen sie, wenn Charakter-IDs eingeschaltet sind.

## 2026.0.31-beta

Über die Fahrzeuginfo im eNOTF v1 lassen sich Mängel wieder ohne ignis-Konto melden, solange „Nur mit ignis-Konto“ ausgeschaltet ist. Bisher lehnte der Server die Meldung ohne Konto ab. Die Mängelliste und das Bearbeiten bleiben Konten mit den passenden Rechten vorbehalten.

## 2026.0.30-beta

Im eNOTF v1 speichert eine Crew wieder ohne ignis-Konto, solange „Nur mit ignis-Konto“ ausgeschaltet ist. Seit dem Frühjahr verlangte der Server dafür immer ein Konto: Das Protokoll ließ sich öffnen, aber Eingaben, Teilen, Patienten-Sync und Klinikcode schlugen fehl. Ganz ohne Anmeldung bleibt das Speichern gesperrt.

Die Ankunftstafel der Klinik aktualisiert sich auch ohne Anmeldung wieder alle 15 Sekunden. Bisher zeigte sie neue Voranmeldungen erst nach einem Neuladen der Seite.

## 2026.0.29-beta

In der Reanimationssituation im eNOTF erscheinen die Begründungen erst nach „Reanimation nicht durchgeführt,“ und die Detailfragen erst, wenn „Reanimation durchgeführt“ gewählt ist. Bisher waren beide Spalten von Anfang an offen. Das gilt für v1 und v2.

## 2026.0.28-beta

Die Freigabeseite im eNOTF v1 lässt sich wieder öffnen. Seit 2026.0.22-beta brach sie mit einem Fehler ab, weil die Prüfung der Reanimationsdetails mit dem gespeicherten Protokoll nicht zurechtkam.

## 2026.0.27-beta

Neben der Dienstnummer in der Mitarbeiterliste und im Profilkopf gibt es keinen Kopieren-Knopf mehr.

Das Docker-Image ist auf GitHub jetzt mit dem Repository verknüpft und erscheint dort unter Packages.

## 2026.0.26-beta

Es gibt jetzt eine ausführliche Installationsanleitung in der [INSTALL.md](https://github.com/EmergencyForge/ignis/blob/main/INSTALL.md). Sie beschreibt die Installation auf einem Webspace mit dem Assistenten, auf einem eigenen Server mit Apache oder nginx und mit Docker, dazu Reverse Proxy und HTTPS, Cloudflare, Cronjobs, Updates und Backups.

Docker wird offiziell unterstützt. Mit `docker-compose.prod.yml` startet ignis aus dem fertigen Image zusammen mit MariaDB, Daten und Plugins liegen in eigenen Volumes und überstehen ein Neuanlegen des Containers. Das Image prüft seinen Zustand selbst. Updates kommen als neues Image, der Updater in den Einstellungen zeigt im Container nur noch an, wie das geht.

Der Installationsassistent im Installationspaket ist überarbeitet. Er verlangt PHP 8.3, trägt Domain, Basis-Pfad und den neuen Servernamen direkt in die Einstellungen ein und startet kein Composer mehr. Die Fortschrittsanzeige läuft jetzt wirklich mit, und bricht die Installation ab, lässt sich der Assistent erneut aufrufen. Ohne mitgeliefertes Paket lädt er die neueste Version, auch wenn sie eine Beta ist. Am Ende erklärt er, dass die erste Discord-Anmeldung Administrator wird und wie es weitergeht.

Die eNOTF-Abrechnung aus ignisTab funktioniert wieder. Seit April lehnte ignis die Anfragen des Gameservers ab, weil die Schnittstelle eine Browser-Anmeldung verlangte. Jetzt reicht der API-Schlüssel.

Ein abweichender Datenbank-Port (`DB_PORT`) wird jetzt überall beachtet, auch beim Einrichten der Datenbank. Das nginx-Beispiel speichert Skripte und Styles nicht mehr tagelang zwischen und erlaubt die Zertifikatsprüfung von Let's Encrypt.

## 2026.0.25-beta

Seitliche Fenster gleiten jetzt ruhig herein, ohne über den Fensterrand hinauszuschießen und zurückzufedern. Das gilt auch beim Vergrößern und Verkleinern.

Im Editor schließen Schnellleiste, Menüs und das Link-Fenster mit einer kurzen Animation. Wer weniger Bewegung eingestellt hat, sieht weder beim Öffnen noch beim Schließen eine Animation.

Nach einem Update lädt der Browser Skripte und Styles sofort neu. Vorher konnte er bis zu Stunden die alte Fassung verwenden, sodass neue Funktionen erst nach einem harten Neuladen sichtbar waren.

Bilder, die aus keinem Artikel der Wissensdatenbank mehr genutzt werden, entfernt ein täglicher Cron-Job. Bilder, die gerade erst hochgeladen wurden, bleiben einen Tag lang erhalten.

In der eingeklappten Seitenleiste ist die Versionsangabe ausgeblendet, sie steht weiterhin im Footer.

Aktualisiert sind das UI-Paket auf 0.8.6 und das Editor-Paket auf 0.4.1.

## 2026.0.24-beta

Der Editor für Mails, Signaturen, Dokumente und Vorlagen ist neu. Die Werkzeugleiste ordnet die Knöpfe in Gruppen und nutzt dieselben Symbole wie der Rest von ignis. Aktive Formate sind mit einem Strich darunter markiert. Wer Text markiert, bekommt eine Schnellleiste mit Fett, Kursiv, Unterstrichen, Durchgestrichen, Link und „Formatierung entfernen“. Links setzt man in einem kleinen Fenster statt in einer Abfrage, auch mit Strg+K. Neu sind Unterstreichen und Zitate. Jede Stelle bietet nur die Funktionen an, die dort passen, und was dort nicht erlaubt ist, lässt sich auch nicht einfügen.

Die Wissensdatenbank nutzt jetzt denselben Editor. Artikel können Bilder enthalten, die direkt hochgeladen werden. Bestehende Artikel bleiben, wie sie sind, und lassen sich normal weiter bearbeiten. Der bisherige Editor ist entfernt, das macht ignis um rund 34 MB kleiner. Im hellen Theme waren Artikel, Liste und Formular der Wissensdatenbank kaum lesbar, das ist behoben. Außerdem werden Artikel jetzt beim Speichern und Anzeigen gefiltert: Vorher konnte jemand mit Schreibrechten Skripte in einen Artikel einbauen, die bei allen Lesern liefen.

Die Standard-Signatur in den Mail-Einstellungen hat jetzt den Editor und Platzhalter für Name, Dienstgrad, Position, Fachdienste, Dienstnummer, Mailadresse und Organisation. Platzhalter fügt man mit „{{“ oder über die Knöpfe unter dem Editor ein. Beim Schreiben einer Mail setzt ignis die Daten des Absenders ein, vor dem Dienstgrad steht das Dienstgradabzeichen. Ohne gespeicherte Standard-Signatur gilt die eingebaute Vorlage.

Geänderte Rollen und Rechte gelten jetzt beim nächsten Neuladen der Seite, vorher erst nach bis zu fünf Minuten oder nach erneuter Anmeldung.

Einladungen ließen sich nicht löschen, und in der Spalte „Aktionen“ stand Code als Text. Das ist behoben.

Das Profilfoto ändert man jetzt in einem Dialog mit Ablagefläche und dem Hinweis zu Dateityp und Größe. Der Dialog „Über ignis“ in der Fußzeile ist überarbeitet und passt in beiden Themes.

Seitliche Fenster gleiten beim Vergrößern und Verkleinern weich auf die neue Breite.

Aktualisiert sind das UI-Paket auf 0.8.5, das Editor-Paket auf 0.4.0 und Font Awesome auf 7.3.1.

## 2026.0.23-beta

Die Ankündigungen aus dem Forum erschienen auf der Startseite nie. Im Docker-Image schlug jeder Cron-Job fehl, der einen eigenen PHP-Prozess startet, weil der Webserver keinen Pfad zur PHP-Kommandozeile kannte. Betroffen waren auch Warteschlange, Telemetrie, Instanzvernetzung und Speicherbereinigung. Diese Jobs laufen jetzt wieder. Klappt der Abruf der Ankündigungen nicht, nennt die Karte den Grund und verweist auf die Cron-Jobs.

Neue Mails beginnen mit einer Signatur aus dem Mitarbeiterprofil: Name, Dienstgrad, Position, Fachdienste und Organisation. Zwischen Text und Signatur steht eine Leerzeile, die Signatur lässt sich wie normaler Text ändern oder löschen. Eine eigene Signatur und die Standardsignatur aus den Mail-Einstellungen gehen weiterhin vor. Bei Antworten steht die Signatur jetzt über der zitierten Mail. Im Mail-Editor war der Text auf dunklem Hintergrund kaum zu sehen.

Seitliche Fenster wie „Neue Mail“ lassen sich über einen Knopf neben dem Schließen-Kreuz auf die volle Bildschirmbreite vergrößern.

Das Mitarbeiterprofil zeigt das Foto oder einen Platzhalter und darunter „Foto ändern“. Ein Bild lässt sich auch direkt auf das Foto ziehen. Nach dem Kopieren der Dienstnummer stand das Kopier-Symbol neben „Kopiert“, das ist behoben.

Bei der eNOTF-Anmeldung setzt die Auswahl eines Namens aus der Personalliste die hinterlegte RD-Qualifikation daneben, in v1 und v2. Sie lässt sich danach noch ändern.

Aktualisiert ist das UI-Paket auf 0.8.4.

## 2026.0.22-beta

Konten aus der zentralen Anmeldung haben keine Discord-ID und fanden deshalb ihren Mitarbeiter nicht: Eigene Anträge, Dokumente, Termine, das Postfach und die Listen auf der Startseite blieben leer. Konto und Mitarbeiter sind jetzt fest verknüpft. Beim Update verknüpft ignis bestehende Konten über die Discord-ID, wenn genau ein Konto und genau ein Mitarbeiter zusammenpassen. Neue Konten werden bei der Anmeldung über Discord verknüpft oder über eine Einladung, die einem Mitarbeiter gilt. Die Einladung aus dem Mitarbeiterprofil gilt automatisch diesem Mitarbeiter, unter „Einladungen“ lässt er sich auswählen. Von Hand verknüpfen und lösen geht in der Benutzerbearbeitung und im Kontostatus des Profils. Die Discord-ID ist beim Anlegen eines Mitarbeiters keine Pflicht mehr, und das Tablet-Login findet ein Konto auch über den Mitarbeiter mit dieser Discord-ID. Auf der Startseite konnten Konten ohne Discord-ID vorher Dokumente und Anträge anderer sehen.

Die Einstellungen sind neu sortiert in Personal, Zugang, Inhalte, eNOTF, Mail und System und haben ein Suchfeld. Die System-Konfiguration ist in Abschnitte geteilt, jedes Feld hat einen Hinweis. Solange System-URL oder Servername fehlen, weisen Startseite und Einstellungen darauf hin. „Jetzt einrichten“ öffnet die Konfiguration, markiert die offenen Felder und nennt Empfehlungen, etwa eine andere eNOTF-PIN als 1234. Der Einrichtungsschritt auf der Startseite gilt als erledigt, sobald die System-URL gesetzt ist, auch wenn sie im Container aus der Umgebung kommt. Aus „Registrierungscodes“ wurden „Einladungen“.

Das eNOTF fragt in v1 und v2 in der Anamnese den Allgemeinzustand vor dem Ereignis ab (optional) und im Abschluss die Reanimation. Ob reanimiert wurde, ist Pflicht. Wenn ja, sind auch Ursache, Kollaps, Laienreanimation, Defibrillation, ROSC, Klinikaufnahme und die Zeiten Pflicht.

In eNOTF v2 zeigt die Messwert-Maske im Erstbefund die Skala mit den Normbereichen, färbt die Werte und markiert leere Pflichtfelder rot, wie in v1. In der Übersicht stehen bei fehlenden Pflicht-Messwerten wieder die Ausrufezeichen. Der Verlauf rutscht nicht mehr unter die Navigation, wenn das Fenster schmaler wird. eNOTF v2 hat jetzt das Favicon und die Tooltips von ignis.

Ein Serverfehler zeigt jetzt dieselbe Fehlerseite wie 404 und 403, mit einem Fehlercode für die Verwaltung. Vorher fehlten der Seite die Styles.

Aktualisiert ist das UI-Paket auf 0.8.3.

## 2026.0.21-beta

Ein im Panel eingeschaltetes oder abgeschaltetes Plugin wirkte bis zum Neustart des Containers nicht richtig: Seiten wie /enotf-v2/ antworteten mit 404, andere landeten bei einer falschen Aktion und zeigten Fehler 500, etwa die Mail-Einstellungen. Der Routen-Cache wurde zwar neu geschrieben, PHP las aber weiter die alte Fassung aus dem OPcache. Jetzt verwirft ignis diese Fassung beim Neuschreiben.

## 2026.0.20-beta

Texte in der Oberfläche, Meldungen und Seitentitel kommen ohne Gedankenstriche aus. Leere Werte zeigen „-“ oder einen kurzen Hinweis wie „keine Angabe“, Bereiche stehen als „1 bis 25“.

Aktualisiert ist das UI-Paket auf 0.8.2.

## 2026.0.19-beta

Ein freigegebenes eNOTF-Protokoll wird wieder gesperrt angezeigt. Seit April brach das Sperr-Skript an einem leeren Selektor ab, Felder, Auswahllisten und Ankreuzfelder blieben bedienbar. Gespeichert wurde trotzdem nichts, der Server lehnt Änderungen an freigegebenen Protokollen ab.

## 2026.0.18-beta

Die eNOTF-Messwerte zeigen wieder große Kacheln. Seit einer Umstellung im April waren SpO₂, Puls, Blutdruck und die übrigen Werte auf normale Feldhöhe geschrumpft, Beschriftung und Einheit lagen über dem Wert, und leere Pflichtfelder waren nicht mehr rot markiert. Das galt auch für „Verlauf“ beim Hinzufügen von Werten. In den Protokollboxen, auf der eNOTF-Anmeldung und beim Anlegen haben Textfelder wieder ihre größere Schrift und flache Fläche, schreibgeschützte Felder freigegebener Protokolle lassen sich nicht mehr anklicken, und der Teilen-Dialog hat wieder Tablet-Größe. Den Seiten für Klinikcodes und Bettenverfügbarkeit fehlten Schrift, Icons und jQuery, sie laden wieder vollständig. eNOTF v2 sieht unverändert aus.

Die Fehlerseiten 404 und 403 sind neu: eine große Ziffernkontur, über die ein warmer Schein wandert, darunter die aufgerufene Adresse und der Weg zurück. „Vorherige Seite“ erscheint nur, wenn es im Tab eine vorherige Seite gibt. Ist ein Formular abgelaufen, heißt die Seite „Formular abgelaufen“.

Aktualisiert ist das UI-Paket auf 0.8.1.

## 2026.0.17-beta

Die eNOTF-Prüfliste ist neu aufgebaut wie die übrigen Listen. Sie lädt nicht mehr alle Protokolle auf einmal, sondern blättert auf dem Server, sucht über Einsatznummer, Patient und Protokollant und sortiert nach jeder Spalte. Die Filter „Alle“, „Unbearbeitet“ und „Nicht freigegeben“ zeigen weiter ihre Anzahl, der Link von der Dashboard-Kachel führt wie bisher auf die offenen Protokolle. Nach dem Löschen eines Protokolls bleibt die Liste bei derselben Suche, Sortierung und Seite. Protokolle aus dem Verbund stehen wie bisher nur lesend dabei.

Im QM-Dialog der Prüfliste ließ sich nichts speichern, der Dialog meldete jedes Mal einen Fehler. Status und Kommentar werden jetzt gespeichert. Speichern darf nur, wer Protokolle bearbeiten darf.

Kleine Eingabefelder sind wirklich klein: in Tabellenzeilen und neben kleinen Knöpfen 32 px hoch, auf Touch-Geräten 44 px. In normalen Formularen und Filterleisten haben Felder und Knöpfe dieselbe Höhe.

Auswahl-, Datums- und Zeitfelder öffnen überall die Listen und Kalender von ignis statt der Steuerelemente des Browsers, auch in den Plugins MANV, Mail, Wissensdatenbank, fireTab und in den eNOTF-Einstellungen. Zeitfelder nehmen Eingaben wie „800“ oder „8:5“ an und haben eine Auswahl nach Stunden und Minuten im 24-Stunden-Format. Die Hauptfarbe in der System-Konfiguration und die Farbe von Schlagwörtern in der Wissensdatenbank wählt man mit dem Farbwähler von ignis. In der Sichtung des MANV-Boards tragen SK1 bis SK5 ihren Farbpunkt. Im Profil speichern Geschlecht und Geburtsdatum, sobald ein Wert gewählt ist. Die eNOTF-Protokollseiten und die fireTab-App auf dem Tablet behalten ihre Felder, außer im Fahrtenbuch: Dort wählt man die Uhrzeit jetzt ebenfalls mit der Auswahl von ignis.

Vor jedem Dienstgrad steht sein Abzeichen, sofern eines hinterlegt ist: im Profil, in der Personalliste, in der Auswahl beim Anlegen und Filtern, in den Dienstgrad-Einstellungen und in den Regeln der Mail-Verteiler. Abzeichen laden jetzt auch, wenn ignis unter einem Unterpfad läuft.

Die Anmeldeseite zeigt rechts das ignis-Zeichen als leuchtende Kontur über aufsteigender Glut, darunter Organisation und Stadt. Die nachgebaute Vorschau der Anwendung entfällt. Wer im System weniger Bewegung eingestellt hat, sieht ein ruhiges Bild. Eine eigene Hauptfarbe aus der System-Konfiguration färbt jetzt auch die Anmeldeseite.

Die fireTab-Einsatzansicht und die QM-Liste brachen ab, wenn der Einsatzleiter keinen Namen hatte. Anträge übernahmen bei Männern die weibliche Dienstgradbezeichnung und umgekehrt. Die Farbe eines Schlagworts in der Wissensdatenbank wird beim Speichern geprüft, vorher ließ sich darüber CSS in die Seite schreiben. Das Profilprotokoll schreibt „Dienstgrad“ statt „Rank“.

Aktualisiert ist das UI-Paket auf 0.8.0.

## 2026.0.16-beta

Das Dashboard schnitt seinen Inhalt ab: Die helle Inhaltsfläche endete nach einer Fensterhöhe, und die Kacheln darunter liefen über ihren Rand hinaus. Eine alte Regel aus der ersten Version machte die Seite genau ein Fenster hoch. Jetzt wächst die Fläche mit dem Inhalt, der Footer steht wie auf allen Seiten unten in ihr.

Kacheln, Links in der Seitenleiste, Tabellenköpfe und das Logo wurden beim Überfahren unterstrichen. Unterstrichen werden jetzt nur noch Textlinks.

Kopfzeile, Footer und Anmeldung zeigen das ignis-Zeichen neben dem Schriftzug. Das Zeichen trägt die Hauptfarbe, der Schriftzug steht in der Textfarbe. Auf sehr schmalen Handys bleibt in der Kopfzeile nur das Zeichen. Ein eigenes Logo aus der System-Konfiguration bleibt, wie es ist.

Alle Verwaltungsseiten wurden am Rechner und am Handy in beiden Themes durchgesehen. Im hellen Theme waren die Überschriften im Ankündigungsfenster weiß auf weiß, sie sind wieder lesbar. Die eNOTF-Einstellungen und die Prüfliste stehen jetzt in derselben Spalte wie die übrigen Seiten, der Footer schließt bündig an. Auf den MANV-Seiten, in Profil, Kalender, Fahrtenbuch, Beladelisten, Systemprotokoll, Cronjobs, Telemetrie und Plugins sitzen Abstände, Knöpfe und Kopfzeilen wieder richtig, und am Handy läuft nichts mehr aus dem Bild. Native Auswahlfelder haben denselben Pfeil wie die übrigen Dropdowns, Mehrfachauswahl und Datumsfelder sind so hoch wie die anderen Felder.

Aktualisiert sind twig 3.30.0, monolog 3.12.1, league/oauth2-client 2.9.1 und phpstan 2.2.16, dazu das UI-Paket 0.7.2.

## 2026.0.15-beta

ignis sieht neu aus. Mit dem UI-Paket 0.7.1 wird das Grau kühler, die Ecken werden runder, und Farbe haben nur noch Daten, Status und die eine Hauptaktion einer Seite. Seitenleiste, Kopfzeile, Reiter und Filter sind grau, der aktive Eintrag in der Seitenleiste, aktive Reiter und der gewählte Mail-Ordner sind deshalb nicht mehr orange. Primärknöpfe sind orange mit dunkler Schrift, und jede Seite hat höchstens einen davon. Seitenleiste und Kopfzeile liegen ohne eigene Fläche auf einem dunkleren Grund und gehen ineinander über. Darauf liegt der Seiteninhalt als hellere Fläche mit runden Ecken und leichtem Schatten, rechts und unten bleibt ein schmaler Rand frei. Auf dem Handy reicht der Inhalt bis an den Bildschirmrand. Die Grundschrift ist 14 px groß. Knöpfe und Eingabefelder sind in der Dichte „Komfortabel“ 40 px hoch, in „Kompakt“ 36 px und auf Touch-Geräten immer 44 px.

Das Dashboard ist jetzt eine Übersicht über den Dienst. Oben stehen Kacheln für die Einsätze von heute, die einsatzbereiten Fahrzeuge und die eNOTF-Protokolle, die noch nicht freigegeben sind; ist eines offen, wird die Kachel rot, und ein Klick öffnet die Prüfliste mit genau diesen Protokollen. Darunter zeigen kleine Kurven die Einsätze je Stunde und je Tag, und die Fahrzeuge stehen mit ihrem Status in einer Liste. Rechts sammeln sich Hinweise, etwa zu offenen Protokollen oder zu Fahrzeugen in Status 6. Diagramme sind cyan, sandfarben und grau, Orange kommt darin nicht vor, damit nichts davon wie ein Alarm wirkt. Was jemand ohne die passenden Rechte nicht sehen darf, fehlt auf dem Dashboard.

Die Statusfilter in den Listen (Benutzer, Anträge, Fahrzeuge, Mängel, Posteingang, eNOTF-Prüfliste und fireTab-Verwaltung) zeigen, wie viele Einträge hinter jedem Filter stehen, die eNOTF-Prüfliste hat dazu den Filter „Nicht freigegeben“. Das MANV-Board ordnet die Patienten in Spalten nach Sichtungskategorie, jede Spalte in der Farbe ihrer Kategorie, und auch die Knöpfe der Schnell-Sichtung tragen die Farbe ihrer Kategorie. Fahrzeugtypen und die Arten der Beladelisten stehen in grauen Chips, Feuerwehrfahrzeuge sind also nicht mehr rot markiert. Die Suche in der Kopfzeile zeigt ihr Kürzel Strg K, die Glocke trägt einen Punkt, solange etwas ungelesen ist, und eine neue Meldung lässt einmal einen Lichtstreifen über sie laufen. Auf der Anmeldeseite steht das Formular in einem eigenen Rahmen.

Die eNOTF-Protokollseiten sehen absichtlich genauso aus wie vorher, ebenso die fireTab-App auf dem Tablet. Die eNOTF-Verwaltung mit Prüfliste, POIs, Medikamenten und Schnellzugriff hat dagegen den neuen Look, und ihre Statusfilter sind dieselben wie in den übrigen Listen.

Auf dem Handy laufen Listen nicht mehr über den rechten Rand, die Tabelle scrollt in ihrer Karte, und unter den Seitentiteln ist die große Lücke verschwunden. Im dreispaltigen Mail-Postfach hat der Betreff mehr Platz.

Eine eigene Hauptfarbe aus der System-Konfiguration (`SYSTEM_COLOR`) kam bisher nicht an, ignis blieb orange. Jetzt färbt sie im hellen wie im dunklen Modus Primärknöpfe, Fortschrittsbalken und den Fokusrahmen, die Schrift auf dem Knopf wählt ignis so, dass sie lesbar bleibt. Die eNOTF-Protokollseiten und die fireTab-App bleiben orange. Die System-Konfiguration warnt, wenn die Hauptfarbe so rot ist, dass Knöpfe und Fortschrittsbalken wie Warnungen aussehen.

Der Kalender öffnete sich seit der Umstellung auf das UI-Paket nicht mehr, die Seite blieb leer. Er lädt wieder. Im Posteingang landeten Benachrichtigungen zwischen Mitternacht und zwei Uhr unter „Gestern“, und die angezeigten Uhrzeiten lagen zwei Stunden daneben, wenn die Datenbank in UTC läuft. Beides richtet sich jetzt nach der Ortszeit.

Plugins mit eigenen Styles finden die Änderungen an Farben, Ecken und Bausteinen in der README des UI-Pakets im Abschnitt „Funke (0.7.0)“ unter „Beim Umstieg“.

## 2026.0.14-beta

Weitere Stellen, an denen ein präparierter Link oder ein eingebettetes Bild etwas auslösen konnte, gehen nur noch über ein Formular mit Sicherheitstoken: Benutzerkonten löschen und deaktivieren, eNOTF-Vitalwerte löschen und der EMD-Fahrzeugimport. Die ungenutzte Seite, die Vitalwerte endgültig löschen wollte, ist entfernt. Die eNOTF-Voranmeldung schrieb jedes abgeschickte Formular samt Diagnose und Freitext in eine Logdatei neben dem Template; das entfällt, und das Update löscht die alte Datei. Der Updater lehnt Download-Adressen mit `../` ab, über die sich vorher ein Paket aus einem fremden Repository laden ließ. Cron-Webhooks prüfen ihr Ziel jetzt auch für IPv6 und schicken den Request an genau die geprüfte Adresse, damit eine zwischendurch geänderte DNS-Antwort nicht doch ins interne Netz führt (cron-scheduler 0.1.1). Der Dokumenteditor bringt das Sicherheitsupdate von TipTap 3.31.4 mit (editor 0.3.1).

eNOTF v1 gibt Einsatznummern, Patientendaten, Freitexte und Seitentitel jetzt überall maskiert aus. Bisher ließ sich über einen präparierten Namen oder eine Einsatznummer Skript in Übersicht, Druckansicht, QM-Log oder Arrivalboard einschleusen. Die ENR-Brücke nimmt nur noch Einsatznummern aus Ziffern und Unterstrich mit höchstens 40 Zeichen an, die Voranmeldung prüft Priorität, Datum, Uhrzeit, Alter, GCS und Textlängen und weist ungültige Angaben ab. Aussehen und Ablauf von eNOTF bleiben, wie sie sind.

ignisTab kann sich ohne Discord-OAuth anmelden, das im FiveM-Browser nicht funktioniert: Der FiveM-Server holt mit dem API-Schlüssel einen Einmal-Token für die Discord-ID des Spielers, das Tablet meldet sich damit an. Das gilt nur für bestehende, aktive Benutzer, ein Konto entsteht dabei nie; teilen sich zwei aktive Konten eine Discord-ID, gibt es keinen Token. Eingeschaltet wird es unter Einstellungen › System-Konfiguration › Funktionen mit `TABLET_LOGIN_ENABLED`, ab Werk ist es aus. Die Einzelheiten stehen in der README.

Im Mail-Plugin verschickt ein Postfach höchstens eine Mail alle zehn Sekunden. Der Abstand lässt sich unter Einstellungen › Mail zwischen 0 (aus) und 3600 Sekunden einstellen, Entwürfe speichern bleibt frei. Dynamische Verteiler können jetzt auch nach Fachdiensten auswählen; ein Fachdienst, den niemand hat, trifft niemanden statt alle. Wer auf der Mail-Seite im Drawer sendet oder einen Entwurf verwirft, sieht die Änderung sofort in Liste, Ordnerzählern und Sidebar.

Die Oberfläche kommt aus dem UI-Paket 0.6.0, die alten Klassennamen gibt es dort nicht mehr: `--success`, `--warning` und `--error` bei Hinweisen, Chips und Snackbars, `--accent`, `--soft-*`, `--outline-*`, `--success`, `--info` und `--warning` bei Knöpfen sowie `ignis-filter-links`. ignis selbst nutzt nur noch die neuen Namen (`ok`, `warn`, `danger`, `primary`, `secondary`, `segmented`). Plugins, die die alten Klassen setzen, verlieren dort ihr Aussehen und sollten umstellen. Der Tooltip am eNOTF-Session-Symbol zeigt jetzt den aktuellen Verbindungsstatus statt des Texts beim Laden der Seite, und eine Mehrfachauswahl schließt, sobald der Fokus sie verlässt.

Das Lexikon der Wissensdatenbank öffnet wieder, die Übersicht brach bisher ab, sobald sie einen Eintrag zeigte, die Detailseite immer. Aufträge in der Warteschlange scheiterten im Worker alle mit einem Typfehler; die Discord-Webhooks aus eNOTF und FireTab kommen jetzt an. Cron-Aufgaben vom Typ „Job“ meldeten Erfolg und scheiterten dann ebenfalls im Worker; sie laufen jetzt über denselben Weg.

Der Updater ist in einzelne Bausteine zerlegt (Release-Quelle, Versionsregeln, Archivprüfung, Sicherung, Dateikopie, `version.json`, Diagnose, Composer), das Verhalten beim Update bleibt gleich. Dabei sind einige Fehler aufgefallen und behoben: Ließ sich `version.json` nicht schreiben, meldete das Update trotzdem Erfolg und bot sich danach erneut an. Eine beschädigte `version.json` ergibt eine verständliche Meldung statt eines Typfehlers. Eine Branch-Installation zählte die Build-Nummer doppelt hoch. Die Diagnose suchte auf umgezogenen Installationen in den alten Ordnern und meldete deshalb immer einen Fehler, fand ihre eigenen Berichte nicht und hob sie unbegrenzt auf; jetzt bleiben die zehn neuesten. Ein unbegrenztes `memory_limit` gilt nicht mehr als zu wenig Speicher. Branches und Commits im Entwicklermodus laden wie Releases über cURL und mit `IGNIS_GITHUB_TOKEN`, auch ohne `allow_url_fopen`.

Für Entwickler: Die PHPStan-Baseline ist von rund 1.100 auf 166 Meldungen geschrumpft, vor allem durch typisierte Relationen, Scopes und Array-Typen; am Verhalten ändert das nichts. Die CI testet und baut gegen einen festen WebPackages-Tag aus `.github/webpackages-ref` statt gegen dessen `main`. Sie führt jetzt auch die Feature- und Integrationstests gegen eine Datenbank aus und schlägt fehl, wenn ein Test scheitert; bisher blieb sie grün, obwohl diese Tests gar nicht liefen.

## 2026.0.13-beta

Löschen geht nur noch über einen Knopf mit Rückfrage und Sicherheitstoken, nicht mehr über einen einfachen Link. Das betrifft Mitarbeiter, Kommentare im Profil und eNOTF-Protokolle. Vorher reichte ein präparierter Link oder ein eingebettetes Bild auf einer beliebigen Seite, um als angemeldeter Admin unbemerkt etwas zu löschen. Protokolle ließen sich außerdem ohne Rückfrage löschen.

In den eNOTF-Einstellungen funktionieren „Löschen“ bei Quicklinks und Kategorien wieder; die Knöpfe liefen bisher ins Leere. Die QM-Protokollliste zeigt Patientennamen und Freigeber jetzt sicher an, ein Name mit HTML darin konnte vorher Skript im Admin-Bereich ausführen.

## 2026.0.12-beta

Neu ist das mitgelieferte Plugin „Mail“: ein internes Postfach für jeden Mitarbeiter, das wie ein Mailprogramm funktioniert, aber nichts nach außen schickt. Adressen entstehen aus dem Namen (`m.mueller@ignis.ef` oder `max.mueller@ignis.ef`, einstellbar), das Postfach mit dem Mitarbeiter. Im Archiv-Dienstgrad oder nach dem Löschen wird es stillgelegt, alte Mails bleiben lesbar. Für den Bestand legt `php cli/intra.php mail:backfill` die Postfächer an.

Geschrieben wird im Drawer mit An, CC und BCC samt Vorschlägen aus dem Adressbuch, formatiertem Text mit Links, Anhängen (Bilder, PDF, Text, bis 10 MB je Mail) und Signatur. Entwürfe speichern sich beim Tippen. Die Ordner heißen Posteingang, Gesendet, Entwürfe, Archiv und Papierkorb; ab 1200 px stehen Ordner, Liste und Lesebereich nebeneinander. Neue Mails zeigen die Glocke und ein Zähler am Eintrag „Mail“, die globale Suche findet die eigenen unter „Mails“.

Verteiler gibt es als feste Liste oder als Regel nach Rolle, Dienstgrad oder RD-/FW-Qualifikation; je Verteiler lässt sich festlegen, ob alle oder nur die Verteiler-Verwaltung daran schreiben. Die Postfachverwaltung korrigiert Adressen, sperrt Postfächer und wechselt Domains, sieht aber keine Mails. Neue Rechte: `mail.use`, `mail.lists.manage`, `mail.domain.choose`, `mail.admin`. Die Einstellungen (Domain, Muster, erlaubte Domains, Standard-Signatur) liegen unter Einstellungen › Mail, weil sie dort geprüft werden. Die allgemeine System-Konfiguration zeigt nur noch Werte, die sich dort auch bearbeiten lassen.

Ein Postfach gehört fest einem Benutzerkonto. Passt genau ein Konto zum Mitarbeiter, wird es automatisch zugeordnet, bestehende Postfächer bei der Migration. Ein später geändertes Discord-Tag in der Personalakte verschiebt das Postfach nicht. Umhängen geht nur über „Konto zuordnen“ in der Postfachverwaltung, nie auf das eigene Konto; das bisherige Konto bekommt einen Hinweis, das Audit-Log hält es fest. Anhänge tragen immer die Endung ihres erkannten Typs, doppeltes Senden stellt nicht doppelt zu, und eine Mail ohne erreichbaren Empfänger wird nicht abgeschickt. Antworten zitieren höchstens zehn Ebenen. `mail:backfill` läuft jede Nacht.

Die Anmeldeseite ist aufgeräumter: links nur noch ein Logo, die Begrüßung und die Anmeldung, rechts eine animierte Vorschau der Anwendung. Die Zahlen darin sind erfunden, die Anmeldeseite fragt nichts aus der Datenbank ab. Auf schmalen Bildschirmen entfällt die Vorschau.

## 2026.0.11-beta

Die Bausteine der Oberfläche (Knöpfe, Formulare, Dialoge, Tabellen, Karten, Hinweise und mehr) kommen jetzt aus dem gemeinsamen UI-Paket, das auch Lex nutzt. ignis bringt dadurch rund 5.500 Zeilen eigenes CSS weniger mit. Die Kontraste im hellen Theme übernehmen die Korrekturen aus Lex: Text auf farbigen Flächen bleibt überall gut lesbar.

Knöpfe gibt es jetzt in vier Stufen: Primär, Sekundär, Ghost und Gefahr. Die bisherigen Sonderformen (grün, gelb, umrandet, getönt) erscheinen als Sekundär-Knopf, Erfolg-Knöpfe als Primär. Die kleine Zeile über dem Seitentitel ist gedämpft statt orange in Großbuchstaben. Auf der Anmeldeseite ist die rechte Bildspalte mit Logo und Text wieder zu sehen, auf der Einstellungsübersicht stehen Titel und Beschreibung der Kacheln einheitlich untereinander, und im Suchfeld der Mitarbeiterliste überdeckt die Lupe nicht mehr den Text.

## 2026.0.10-beta

Die globale Suche (Strg K) findet Mitarbeiter, Fahrzeuge, Dokumente, Mängel und Vorlagen jetzt auch bei einem Tippfehler oder vertauschten Umlaut, markiert diese Treffer dezent mit „ähnlich" und lässt Kennungen wie Dienstnummer oder Kennzeichen bewusst unangetastet.

## 2026.0.9-beta

Das System-Logo auf der System-Konfiguration lässt sich jetzt per Drag & Drop oder Dateiauswahl hochladen, statt nur über einen Pfad oder eine URL im Textfeld gepflegt zu werden. Erlaubt sind PNG, JPEG und WebP bis 2 MB; SVG nimmt der Upload bewusst nicht an, weil eine hochgeladene SVG-Datei Skript enthalten könnte. Ein neuer Upload löscht die vorher hochgeladene Datei, „Logo entfernen" setzt wieder auf die ignis-Wortmarke zurück. Das Textfeld für Pfad oder URL bleibt als Alternative hinter einer Ausklapp-Zeile erhalten, bestehende Installationen mit eigenem Pfad laufen unverändert weiter.

## 2026.0.8-beta

Die eNOTF-Verwaltungsseiten (POIs, Medikamente, Schnellzugriff, Kategorien, Prüfliste) hatten seit dem letzten Umbau der Topleiste eine unformatierte Bar, weil ihre Shell den neuen Skin nie gesetzt hat. Die Sidebar hatte sich mit rund zwanzig „Einstellungen“-Zeilen vollgestellt, die man selten braucht; die meisten davon ziehen jetzt auf eine eigene Übersichtsseite mit gruppierten Kacheln um, erreichbar über eine neue „Verwaltung“-Gruppe. Das Profilbild im Mitarbeiter-Profil lässt sich jetzt per Drag & Drop oder Dateiauswahl ändern statt nur über den kleinen Kamera-Knopf.

## 2026.0.7-beta

Läuft ignis unter einem Unterpfad wie `/intra/`, leitet die eNOTF-Sperre nach Inaktivität wieder auf den Sperrbildschirm des Plugins weiter statt auf eine nicht vorhandene Seite. Der Footer steht wieder am unteren Rand und in derselben Spalte wie der Inhalt; sein Logo lädt auch unter einem Unterpfad.

Die Navigationspunkte der Sidebar zeigen ihren Tooltip nur noch eingeklappt; die Schnellaktionen (+) haben einen eigenen Tooltip statt des Browser-Titels. Die eingeklappte Leiste ist etwas breiter und ohne Scrollbalken. Mit dem UI-Paket 0.4.1 hat das Suchfeld der Befehlspalette keinen zusätzlichen Fokusring mehr, seine Fokuslinie ist deutlicher, und die Bereichs-Chips behalten ihre Unterkante. In seitlich aufklappenden Formularen (Drawer) wird der Fokusring der Felder nicht mehr abgeschnitten.

Das Dashboard zeigt statt der Neuigkeiten und des Blogs die Ankündigungen aus dem Forum (forum.emergencyforge.de), angepinnte Themen zuerst. Der Blog-Abruf ist entfernt: das Blog-Widget entfällt, eine Migration löscht seinen Cron-Eintrag und die Blog-Cache-Tabellen. Eine zweite Migration leert den bisherigen Neuigkeiten-Cache, der nächste Abruf füllt ihn mit den Ankündigungen. Die Forum-Adresse lässt sich optional über den Konfigurationsschlüssel `FORUM_URL` ändern, Vorgabe ist `https://forum.emergencyforge.de`.

Logo, Wortmarke und Favicons sind durch die neue ignis-Marke (eckiges i) ersetzt.

## 2026.0.6-beta

ignis übernimmt den gemeinsamen Look „Temper" aus dem UI-Paket: die Sidebar schwebt jetzt frei über dem Hintergrund statt am Rand zu kleben, Leerzustände sehen in der ganzen Anwendung gleich aus, und ein Wechsel zwischen hell und dunkel blendet über statt hart umzuschalten. Wer noch nie eine Dichte gewählt hat, sieht jetzt „Luftig“, auch in bestehenden Konten; wer „Kompakt“ gewählt hat, behält es. Die Wahl liegt pro Browser und Konto im Browser, auf einem neuen Gerät gilt deshalb zuerst „Luftig“.

Die mitgelieferten Plugins firetab, knowledge-base und manv-board (jetzt 1.1.0) brauchen diese ignis-Version, weil ihre Leerzustände den gemeinsamen Baustein `templates/partials/empty.php` nutzen.

Bei einer eigenen Systemfarbe leitet ignis den zweiten Verlaufston für Wortmarke, Primärknöpfe und die aktive Sidebar-Marke automatisch daraus ab, ohne zusätzliche Einstellung.

## 2026.0.5-beta

Die Sync-Anmeldung respektiert jetzt offene, einladungsgebundene und deaktivierte Registrierung. Neue Benutzer erhalten die Standardrolle; bestehende Zuordnungen und Kontosperren bleiben wirksam. Einladung, Benutzerkonto und Sync-Zuordnung werden gemeinsam gespeichert.

Vor diesem Produktupdate Fabrica aktualisieren. Die neue Datenbankmigration erlaubt Sync-Konten ohne Discord-ID. Bestehende Discord-Konten müssen zur Übernahme ihrer Rollen und Daten weiterhin ausdrücklich zugeordnet werden.

## 2026.0.4-beta

Der zentrale Login heißt jetzt „Mit Sync anmelden“ und zeigt das EmergencyForge-Logo. Die direkte Discord-Anmeldung eigenständiger Installationen bleibt unverändert.

## 2026.0.3-beta

Der interne EmergencyForge-Login ist für unsere Fabrica-Instanzen verfügbar.
Die Anmeldung läuft zentral über Fabrica und auth.emergencyforge.de;
Zugänge und fachliche Rollen bleiben in ignis.

- Einmalcodes mit PKCE und State verbinden die Anmeldung mit der jeweiligen Instanz.
- Bestehende lokale Konten werden ausdrücklich über `tools/fabrica-identity.php` zugeordnet. Der Login legt keine Konten oder Adminrechte automatisch an.
- Zentrale Sitzungen und Kontozuordnungen werden spätestens nach 60 Sekunden erneut geprüft. Eine abgelehnte oder nicht erreichbare Prüfung beendet die lokale Benutzersitzung.
- Das Container-Image trägt `de.emergencyforge.fabrica.login=1`, damit Fabrica die Unterstützung vor einem Update oder Restore prüfen kann.

Der Modus ist ausschließlich für EmergencyForge-eigene, durch Fabrica verwaltete
Instanzen vorgesehen. Andere Installationen verwenden weiterhin ihren direkten
Discord-Login. Ein Update allein schaltet den Anmeldemodus nicht um.

Vor der Aktivierung die Migration `20260914000005_fabrica_identities.php`
ausführen, vorhandene Konten zuordnen und den Modus in Fabrica ausdrücklich
aktivieren. Die Schritte stehen in [EMERGENCYFORGE_AUTH.md](EMERGENCYFORGE_AUTH.md).

Diese Version bleibt eine Vorabversion. Ein vollständiger Login-Test gegen
die eingerichtete Auth-Instanz gehört zur Aktivierung auf dem Zielsystem.

Seit der vorherigen Beta sind außerdem die gemeinsame Oberfläche, der
Dokumenteditor und die Paketmigration enthalten. Weitere Korrekturen betreffen
CSRF-Prüfungen schreibender Routen, Dashboard-Links, Uploads, Fahrzeugstationierung
und die Darstellung der eNOTF-v1-Module.

Der neue Login-Integrationstest verwendet die von PHPStan erkannte Query-API
für die Kontoanlage. Diese Fassung ersetzt den Release-Entwurf 2026.0.2-beta.
