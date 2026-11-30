/**
 * Calendar Page: initialisiert FullCalendar, den Bearbeiten- und den
 * Detail-Dialog (Dialog.form / Dialog). Anlegen läuft über die Seite
 * /calendar/create im Drawer, die Formular-Dynamik steht in calendar-form.js.
 *
 * Konfiguration kommt aus window.CalendarPageConfig (im Template gesetzt).
 * FullCalendar muss vorher geladen sein (assets/fullcalendar/... im Plugin).
 *
 * Der Dialog kommt aus dem UI-Paket über window.Dialog. Ein relativer
 * Import auf ../ui/dialog.js geht hier nicht: die Datei liegt unter
 * /plugins/calendar/assets/, nicht neben den Kern-Modulen. Das Modul läuft
 * nach dem Kopf der Seite, der dialog.js schon geladen hat.
 */

import { bindEventForm } from './calendar-form.js';

const Dialog = window.Dialog;

(function () {
    'use strict';

    const CFG = window.CalendarPageConfig || {};
    const root = document.getElementById('calendar-grid');
    if (!root) return;

    if (!window.FullCalendar) {
        root.innerHTML = '<div class="ignis-alert ignis-alert--danger m-3">'
            + '<strong>FullCalendar nicht geladen.</strong> '
            + 'Bitte das Bundle in <code>assets/_ext/fullcalendar/index.global.min.js</code> einsetzen, siehe README.'
            + '</div>';
        return;
    }

    // ── State ───────────────────────────────────────────────────────────
    const filterState = {
        categories: new Set(),
    };
    document.querySelectorAll('.filter-category').forEach((cb) => {
        if (cb.checked) filterState.categories.add(cb.dataset.category);
    });

    const viewKey = `ignis.calendar.view.${document.body.dataset.preferenceKey || 'local'}`;
    let initialView = window.matchMedia('(max-width: 640px)').matches ? 'listWeek' : 'dayGridMonth';
    try { const stored = localStorage.getItem(viewKey); if (['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listWeek'].includes(stored)) initialView = stored; } catch { /* Storage is optional. */ }
    root.addEventListener('click', event => {
        const button = event.target.closest('.fc-dayGridMonth-button, .fc-timeGridWeek-button, .fc-timeGridDay-button, .fc-listWeek-button');
        if (!button) return;
        const view = ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listWeek'].find(name => button.classList.contains(`fc-${name}-button`));
        try { localStorage.setItem(viewKey, view); } catch { /* Storage is optional. */ }
    });

    let previousRange = null;
    let motionRevision = 0;

    // ── FullCalendar-Instance ───────────────────────────────────────────
    const calendar = new window.FullCalendar.Calendar(root, {
        locale: 'de',
        firstDay: 1,
        initialView,
        datesSet: info => {
            const next = { start: info.start.getTime(), type: info.view.type };
            const old = previousRange; previousRange = next;
            if (!old || (old.start === next.start && old.type === next.type)) return;
            const revision = ++motionRevision;
            requestAnimationFrame(() => {
                if (revision !== motionRevision) return;
                const direction = old.type === next.type ? Math.sign(next.start - old.start) * 12 : 0;
                window.ignis?.motion?.fadeIn(root.querySelector('.fc-view-harness'), 180, direction);
            });
        },
        height: 'auto',
        nowIndicator: true,
        eventDisplay: 'block',
        headerToolbar: {
            left:   'prev,next today',
            center: 'title',
            right:  'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },
        buttonText: {
            today: 'Heute', month: 'Monat', week: 'Woche', day: 'Tag', list: 'Agenda',
        },
        events: (info, success, failure) => {
            const url = CFG.eventsApiUrl
                + '?from=' + encodeURIComponent(info.startStr)
                + '&to='   + encodeURIComponent(info.endStr);
            fetch(url, { credentials: 'same-origin' })
                .then((r) => r.json())
                .then((data) => {
                    const events = Array.isArray(data) ? data : (data.events || []);
                    success(events.filter(applyFilters));
                })
                .catch(failure);
        },
        eventClick: (info) => {
            info.jsEvent.preventDefault();
            const realId = info.event.extendedProps?.eventId ?? info.event.id;
            openDetailModal(realId);
        },
        eventDidMount: (info) => {
            // RSVP-Status als data-Attribut + Event-Farbe als CSS-Custom-
            // Property aufs Event-Element schreiben. Die Custom-Property
            // erlaubt den Status-Styles (z.B. 'declined': line-through Text
            // in der Original-Brand-Farbe) Zugriff auf die Event-Farbe,
            // obwohl wir den Inline-background-Style ueberschreiben.
            const resp = info.event.extendedProps?.myResponse;
            if (resp) info.el.setAttribute('data-my-response', resp);
            const color = info.event.backgroundColor || info.event.borderColor;
            if (color) info.el.style.setProperty('--event-color', color);
        },
        dateClick: (info) => {
            openCreateDrawer(info.dateStr);
        },
    });
    calendar.render();

    // Filter-Chip-Toggles in der Toolbar
    document.querySelectorAll('[data-category-chip]').forEach((chip) => {
        chip.addEventListener('click', (e) => {
            // Click auf das Label toggelt die hidden-Checkbox; Browser-Default
            // funktioniert wegen des assoziierten <input>. Wir lesen den
            // neuen Zustand asynchron im naechsten Tick.
            setTimeout(() => {
                const cb = chip.querySelector('.filter-category');
                if (!cb) return;
                const cat = cb.dataset.category;
                if (cb.checked) {
                    filterState.categories.add(cat);
                    chip.classList.add('is-active');
                } else {
                    filterState.categories.delete(cat);
                    chip.classList.remove('is-active');
                }
                calendar.refetchEvents();
            }, 0);
        });
    });

    function applyFilters(event) {
        const cat = event.extendedProps?.category;
        if (cat && !filterState.categories.has(cat)) return false;
        return true;
    }

    // ── Anlegen im Drawer ───────────────────────────────────────────────
    // Das Formular ist eine eigene Seite (GET /calendar/create); mit JS
    // lädt drawer-form.js sie in den Drawer, ein Tag aus dem Kalender
    // kommt als ?date= mit.
    function openCreateDrawer(date) {
        const url = CFG.createUrl + (date ? '?date=' + encodeURIComponent(date) : '');
        if (window.ignis?.drawerForm) {
            window.ignis.drawerForm.load(url);
        } else {
            window.location.href = url;
        }
    }

    // ── Edit-Modal ──────────────────────────────────────────────────────
    function openEditModal(eventId) {
        fetch(CFG.eventApiUrl + '?id=' + encodeURIComponent(eventId), { credentials: 'same-origin' })
            .then((r) => r.json())
            .then((res) => {
                if (!res.success || !res.event) {
                    if (window.showToast) window.showToast('Termin konnte nicht geladen werden', 'error');
                    return;
                }
                Dialog.form({
                    title: 'Termin bearbeiten',
                    template: 'calendarEventFormTemplate',
                    formAction: CFG.updateUrl + '?id=' + encodeURIComponent(eventId),
                    submitLabel: 'Speichern',
                    size: 'lg',
                    onOpen: (dlg) => {
                        prefillForm(dlg.element, res.event);
                        bindEventForm(dlg.element);
                    },
                    onSubmit: (formData, dlg) => submitForm(formData, dlg),
                });
            })
            .catch(() => {
                if (window.showToast) window.showToast('Termin konnte nicht geladen werden', 'error');
            });
    }

    // ── Detail-Modal ────────────────────────────────────────────────────
    function openDetailModal(eventId) {
        fetch(CFG.viewUrl + '?id=' + encodeURIComponent(eventId), { credentials: 'same-origin' })
            .then((r) => r.text())
            .then((html) => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const detail = doc.querySelector('[data-calendar-event-detail]');
                if (!detail) {
                    window.location.href = CFG.viewUrl + '?id=' + encodeURIComponent(eventId);
                    return;
                }
                const dlg = new Dialog({
                    title: 'Termin',
                    body: detail.innerHTML,
                    size: 'lg',
                    actions: [
                        { label: 'Schließen', variant: 'ghost', onClick: (d) => d.close(null) },
                    ],
                    onOpen: (d) => {
                        // Edit-Buttons im Detail-HTML aktivieren
                        d.element.querySelectorAll('[data-edit-event]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                d.close(null);
                                openEditModal(parseInt(btn.dataset.editEvent, 10));
                            });
                        });
                        // RSVP-Form: Submit per AJAX abfangen, damit das Modal
                        // offen bleibt + sich der Active-State live updated.
                        bindRsvpForm(d.element.querySelector('[data-rsvp-form]'), eventId);
                    },
                });
                dlg.open();
            });
    }

    // ── Form-Submit (gemeinsam fuer Create + Edit) ──────────────────────
    function submitForm(_formData, dlg) {
        const form = dlg.element.querySelector('form');
        if (!form) return Promise.resolve();
        const fd = new FormData(form);
        return fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then((r) => {
                if (r.redirected) {
                    // Server antwortet mit Redirect (HTML-Form-Submit-Default).
                    // Wir refetchen Calendar + schliessen Dialog.
                    calendar.refetchEvents();
                    dlg.close('saved');
                    return;
                }
                return r.text().then((txt) => {
                    if (txt.includes('Validierung') || txt.includes('error')) {
                        // Kein dedizierter JSON-Endpoint, Failure einfach via
                        // Re-Render der Page abfangen.
                        window.location.reload();
                    } else {
                        calendar.refetchEvents();
                        dlg.close('saved');
                    }
                });
            })
            .catch(() => {
                if (window.showToast) window.showToast('Speichern fehlgeschlagen', 'error');
            });
    }

    /**
     * Befuellt das Edit-Form mit den Daten aus /api/kalender/event.
     * Wird VOR bindEventForm aufgerufen, damit applyPickerType() den
     * korrekten Wert aus den Inputs ablesen kann.
     */
    function prefillForm(scope, ev) {
        if (!ev) return;

        const set = (selector, value) => {
            const el = scope.querySelector(selector);
            if (el) el.value = value ?? '';
        };

        set('[name="title"]',        ev.title);
        set('[name="description"]',  ev.description);
        set('[name="location"]',     ev.location);
        set('[name="category"]',     ev.category);
        set('[name="color"]',        ev.color);
        set('[name="visibility"]',   ev.visibility);

        // Multi-Select fuer Rollen: setValues setzt die Tags + Hidden-Inputs.
        applyMultiSelectValues(scope, '[data-name="visibility_role_ids[]"]', ev.visibility_role_ids || []);

        // All-Day-Toggle
        const allday = scope.querySelector('[data-allday-toggle]');
        if (allday) allday.checked = !!ev.all_day;

        // Track-Attendance-Toggle (nur fuer visibility=role relevant)
        const trackBox = scope.querySelector('[data-track-attendance]');
        if (trackBox) trackBox.checked = !!ev.track_attendance;

        // Picker-Slots komplett neu aufbauen. Der MutationObserver in
        // datepicker.js / datetimepicker.js initialisiert das frische Element
        // mit dem neuen data-value, was bei einer reinen dataset-Mutation
        // an einem schon initialisierten Picker NICHT passieren wuerde.
        const allDay = !!ev.all_day;
        ['starts_at', 'ends_at'].forEach((fieldName) => {
            const slot = scope.querySelector(`[data-picker-slot="${fieldName}"]`);
            if (!slot) return;
            const value = ev[fieldName] || '';
            slot.innerHTML = '';
            if (allDay) {
                const inp = document.createElement('input');
                inp.type = 'date';
                inp.className = 'ignis-input';
                inp.name = fieldName;
                inp.required = true;
                inp.setAttribute('data-ignis-datepicker', '');
                inp.value = value.slice(0, 10);
                slot.appendChild(inp);
            } else {
                const div = document.createElement('div');
                div.setAttribute('data-ignis-datetimepicker', '');
                div.dataset.name = fieldName;
                div.dataset.required = 'true';
                div.dataset.value = value;
                slot.appendChild(div);
            }
        });

        // Attendees-Multi-Select
        applyMultiSelectValues(scope, '[data-name="attendees[]"]', ev.attendees || []);

        // Recurrence-UI
        if (ev.recurrence_rule) {
            const recurToggle = scope.querySelector('[data-recurrence-toggle]');
            if (recurToggle) recurToggle.checked = true;
            const parts = parseRruleParts(ev.recurrence_rule);
            if (parts.freq) set('[data-rrule="freq"]', parts.freq);
            if (parts.interval) set('[data-rrule="interval"]', String(parts.interval));
            if (parts.byday) {
                scope.querySelectorAll('[data-rrule-byday]').forEach((cb) => {
                    cb.checked = parts.byday.includes(cb.dataset.rruleByday);
                });
            }
            // RRULE-Hidden-Output sofort befuellen, falls user direkt speichert
            const hidden = scope.querySelector('[data-rrule-output]');
            if (hidden) hidden.value = ev.recurrence_rule;
        }
        if (ev.recurrence_until) {
            set('[name="recurrence_until"]', ev.recurrence_until);
        }
    }

    /**
     * Setzt die Werte einer MultiSelect-Komponente. Wenn die Instanz noch
     * nicht existiert (MutationObserver hat noch nicht gefeuert), erzwingen
     * wir eine sofortige Initialisierung via dem globalen Konstruktor.
     * Das vermeidet die Race-Condition beim Edit-Prefill, wo der User
     * sonst leere Felder sehen wuerde und beim Save die Werte ueberschrieben
     * waeren.
     */
    function applyMultiSelectValues(scope, selector, values) {
        const root = scope.querySelector(selector);
        if (!root || !Array.isArray(values)) return;

        // Auch bei leeren Werten initialisieren, sonst bleibt der
        // MultiSelect ein roher <div> ohne Event-Handler, falls der
        // MutationObserver-Tick nicht rechtzeitig durchlief, und der
        // User kann zwar visuell nichts auswaehlen aber das Form
        // submittet trotzdem leere Hidden-Inputs.
        let inst = window.ignisMultiSelectGet?.(root);
        if (!inst && typeof window.MultiSelect === 'function') {
            inst = new window.MultiSelect(root);
        }
        if (inst) {
            inst.setValues(values);
            return;
        }
        requestAnimationFrame(() => {
            const i = window.ignisMultiSelectGet?.(root);
            if (i) i.setValues(values);
        });
    }

    /**
     * Faengt den RSVP-Form-Submit ab und schickt ihn per fetch. Das Modal
     * bleibt offen, Active-State der Buttons wird live umgeswitcht und
     * der Calendar-Feed neu geladen, sodass die Border-Stripes aktualisiert
     * werden.
     */
    function bindRsvpForm(form, eventId) {
        if (!form) return;
        form.addEventListener('click', (e) => {
            const btn = e.target.closest('button[name="response"]');
            if (!btn) return;
            e.preventDefault();
            const response = btn.value;
            const fd = new FormData();
            fd.append('response', response);
            fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(() => {
                    // Active-State umschalten
                    form.querySelectorAll('button[name="response"]').forEach((b) => {
                        b.classList.toggle('is-active', b.value === response);
                    });
                    calendar.refetchEvents();
                })
                .catch(() => {
                    if (window.showToast) window.showToast('RSVP-Update fehlgeschlagen', 'error');
                });
        });
    }

    function parseRruleParts(rule) {
        const out = { freq: null, interval: 1, byday: null };
        rule.split(';').forEach((seg) => {
            const [k, v] = seg.split('=');
            if (!k || !v) return;
            const key = k.toUpperCase();
            if (key === 'FREQ')     out.freq = v.toUpperCase();
            if (key === 'INTERVAL') out.interval = parseInt(v, 10) || 1;
            if (key === 'BYDAY')    out.byday = v.split(',').map((d) => d.toUpperCase());
        });
        return out;
    }

    // Der Knopf Neuer Termin ist ein Link mit data-ignis-drawer (drawer-form.js).

    // ── Subscribe-Dialog (iCal-Feed-URL) ────────────────────────────────
    document.getElementById('btn-subscribe')?.addEventListener('click', () => openSubscribeDialog());

    function openSubscribeDialog() {
        fetch(CFG.subscribeInfoUrl, { credentials: 'same-origin' })
            .then((r) => r.json())
            .then((res) => {
                if (!res.success || !res.url) {
                    if (window.showToast) window.showToast('Subscribe-URL konnte nicht geladen werden', 'error');
                    return;
                }
                showSubscribeDialog(res.url);
            });
    }

    function showSubscribeDialog(initialUrl) {
        let currentUrl = initialUrl;
        const body = `
            <p class="text-sm text-tertiary-text mb-3">
                Mit dieser URL kannst du deinen ıgnıs-Kalender in Apple Calendar,
                Google Calendar oder Outlook abonnieren. Der Sync läuft dann
                automatisch, neue Termine erscheinen ohne Reload.
            </p>
            <div class="flex gap-2 mb-3">
                <input type="text" class="ignis-input" data-subscribe-url readonly value="${escapeHtmlAttr(currentUrl)}">
                <button type="button" class="ignis-btn ignis-btn--secondary ignis-btn--sm" data-subscribe-copy>
                    <i class="fa-solid fa-copy"></i> Kopieren
                </button>
            </div>
            <details class="text-xs text-tertiary-text">
                <summary class="cursor-pointer">Anleitung anzeigen</summary>
                <ul class="mt-2 ml-4 list-disc space-y-1">
                    <li><b>Google Calendar</b>: Andere Kalender → + → Per URL → URL einfügen</li>
                    <li><b>Apple Calendar</b>: Datei → Neues Kalenderabonnement → URL einfügen</li>
                    <li><b>Outlook</b>: Kalender hinzufügen → Aus dem Internet abonnieren → URL einfügen</li>
                </ul>
            </details>
        `;

        const dlg = new Dialog({
            title: 'Kalender abonnieren',
            body: body,
            size: 'md',
            actions: [
                {
                    label: 'Token regenerieren',
                    variant: 'ghost',
                    onClick: (d) => {
                        Dialog.confirm('Die bisherige Abo-Adresse funktioniert danach nicht mehr. Wer sie eingetragen hat, muss die neue übernehmen.', { title: 'Token neu erzeugen?', confirmText: 'Neu erzeugen' }).then((ok) => ok && fetch(CFG.subscribeRotateUrl, { method: 'POST', credentials: 'same-origin' })
                            .then((r) => r.json())
                            .then((res) => {
                                if (res.success && res.url) {
                                    currentUrl = res.url;
                                    const inp = d.element.querySelector('[data-subscribe-url]');
                                    if (inp) inp.value = res.url;
                                    if (window.showToast) window.showToast('Token regeneriert', 'success');
                                }
                            }));
                    },
                },
                { label: 'Schließen', variant: 'ghost', onClick: (d) => d.close(null) },
            ],
            onOpen: (d) => {
                d.element.querySelector('[data-subscribe-copy]')?.addEventListener('click', () => {
                    const inp = d.element.querySelector('[data-subscribe-url]');
                    if (!inp) return;
                    inp.select();
                    navigator.clipboard?.writeText(inp.value).then(() => {
                        if (window.showToast) window.showToast('URL kopiert', 'success');
                    }).catch(() => {
                        document.execCommand('copy');
                    });
                });
            },
        });
        dlg.open();
    }

    function escapeHtmlAttr(s) {
        return String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    // ?action=create (alte Schnellaktion, Lesezeichen): Formular im Drawer
    if (new URLSearchParams(location.search).get('action') === 'create') {
        openCreateDrawer();
    }
})();
