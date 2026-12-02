export function iniciarCalendarioMensual(root) {
    const days = new Map(
        [...root.querySelectorAll('[data-calendar-day]')].map((button) => [
            Number(button.dataset.calendarDay),
            button,
        ]),
    );
    const panels = [...root.querySelectorAll('[data-celebration-day]')];
    const title = root.querySelector('[data-calendar-day-title]');
    let selected;

    const dayFromHash = () =>
        Number(/^#dia-(\d{1,2})$/.exec(window.location.hash)?.[1]);
    function selectDay(day, { updateHash = false, focus = false } = {}) {
        const button = days.get(day);
        if (!button) return;
        selected = day;
        const birthdays = Number(button.dataset.birthdays),
            anniversaries = Number(button.dataset.anniversaries);
        for (const [number, other] of days) {
            other.setAttribute('aria-pressed', String(number === day));
            other.tabIndex = number === day ? 0 : -1;
        }
        for (const panel of panels)
            panel.hidden = Number(panel.dataset.celebrationDay) !== day;
        title.textContent = `${day} de ${root.dataset.monthName}`;
        const birthdayBadge = root.querySelector('[data-day-birthdays]');
        birthdayBadge.textContent = `${birthdays} cumpleaños`;
        birthdayBadge.hidden = birthdays === 0;
        const anniversaryBadge = root.querySelector('[data-day-anniversaries]');
        anniversaryBadge.textContent = `${anniversaries} ${anniversaries === 1 ? 'aniversario laboral' : 'aniversarios laborales'}`;
        anniversaryBadge.hidden = anniversaries === 0;
        root.querySelector('[data-day-no-events]').hidden =
            birthdays + anniversaries > 0;
        root.querySelector('[data-day-empty]').hidden =
            birthdays + anniversaries > 0;
        if (updateHash) window.history.replaceState(null, '', `#dia-${day}`);
        if (focus) button.focus();
    }

    root.classList.add('is-ready');
    selectDay(
        days.has(dayFromHash())
            ? dayFromHash()
            : Number(root.dataset.initialDay),
    );
    root.addEventListener('click', (event) => {
        const target = event.target.closest(
            '[data-calendar-day], [data-calendar-pick-day]',
        );
        if (!target) return;
        event.preventDefault();
        selectDay(
            Number(
                target.dataset.calendarDay ?? target.dataset.calendarPickDay,
            ),
            { updateHash: true },
        );
        if (window.matchMedia('(max-width: 767px)').matches) {
            root.querySelector('[data-day-detail]').scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)')
                    .matches
                    ? 'instant'
                    : 'smooth',
                block: 'start',
            });
        }
    });
    root.addEventListener('keydown', (event) => {
        if (!event.target.matches('[data-calendar-day]')) return;
        const offsets = {
            ArrowLeft: -1,
            ArrowRight: 1,
            ArrowUp: -7,
            ArrowDown: 7,
        };
        let next;
        if (event.key in offsets) next = selected + offsets[event.key];
        else if (event.key === 'Home') next = 1;
        else if (event.key === 'End') next = days.size;
        else return;
        event.preventDefault();
        selectDay(Math.max(1, Math.min(days.size, next)), {
            updateHash: true,
            focus: true,
        });
    });
    window.addEventListener('hashchange', () => selectDay(dayFromHash()));
    root.querySelector('[data-calendar-month-select]').addEventListener(
        'change',
        () => root.querySelector('[data-calendar-month-form]').requestSubmit(),
    );
    root.querySelector('[data-calendar-toggle-list]')?.addEventListener(
        'click',
        (event) => {
            const button = event.currentTarget;
            const expanded = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(expanded));
            button.querySelector('[data-calendar-list-label]').textContent =
                expanded ? 'Mostrar menos' : 'Ver todos';
            root.querySelector('[data-calendar-month-list]').classList.toggle(
                'is-expanded',
                expanded,
            );
        },
    );
    root.querySelector('[data-upcoming-range]').addEventListener(
        'change',
        (event) => {
            const range = Number(event.target.value);
            let visible = 0;
            for (const item of root.querySelectorAll('[data-upcoming-event]')) {
                item.hidden = Number(item.dataset.upcomingEvent) > range;
                if (!item.hidden) visible++;
            }
            root.querySelector('[data-upcoming-empty]').hidden = visible > 0;
            root.querySelector('[data-upcoming-description]').textContent =
                `En los próximos ${range} días, a partir de hoy.`;
        },
    );
}
