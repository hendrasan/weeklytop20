import './bootstrap';

/**
 * Lightweight Sonner-inspired toast system.
 * Uses CSS transitions (interruptible), pauses timers on hover & tab visibility change.
 */
function ensureToastContainer() {
  let container = document.getElementById('wt-toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'wt-toast-container';
    container.setAttribute('aria-live', 'polite');
    container.setAttribute('aria-atomic', 'true');
    container.className =
      'fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 w-[calc(100vw-2.5rem)] max-w-sm pointer-events-none';
    document.body.appendChild(container);
  }
  return container;
}

export function showToast({ title, description = '', type = 'success', action = null, duration = 5000 }) {
  const container = ensureToastContainer();
  const toast = document.createElement('div');
  toast.setAttribute('role', 'status');
  toast.className =
    'ui-toast bg-white text-zinc-900 rounded-xl p-4 shadow-toast flex items-start gap-3';

  const iconMarkup =
    type === 'error'
      ? `<span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
           <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
         </span>`
      : `<span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600">
           <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
         </span>`;

  const actionMarkup = action
    ? `<a href="${action.href}" target="_blank" rel="noopener noreferrer" class="ui-pressable mt-2 inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-zinc-800">${action.label}<svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg></a>`
    : '';

  toast.innerHTML = `
    ${iconMarkup}
    <div class="min-w-0 flex-1">
      <p class="text-sm font-medium text-zinc-900 leading-snug"></p>
      ${description ? '<p class="mt-0.5 text-xs text-zinc-500 leading-relaxed"></p>' : ''}
      ${actionMarkup}
    </div>
    <button type="button" aria-label="Dismiss notification" class="ui-pressable -mr-1 -mt-1 rounded-lg p-1 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-600">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
  `;

  toast.querySelector('p').textContent = title;
  if (description) {
    toast.querySelectorAll('p')[1].textContent = description;
  }

  container.appendChild(toast);

  // Trigger mount transition on next frame
  requestAnimationFrame(() => {
    requestAnimationFrame(() => {
      toast.setAttribute('data-mounted', 'true');
    });
  });

  let remaining = duration;
  let startTime = Date.now();
  let timerId = null;
  let dismissed = false;

  const dismiss = () => {
    if (dismissed) return;
    dismissed = true;
    clearTimeout(timerId);
    document.removeEventListener('visibilitychange', onVisibilityChange);
    toast.setAttribute('data-exiting', 'true');
    window.setTimeout(() => toast.remove(), 260);
  };

  const startTimer = () => {
    if (dismissed || remaining <= 0) return;
    startTime = Date.now();
    timerId = window.setTimeout(dismiss, remaining);
  };

  const pauseTimer = () => {
    clearTimeout(timerId);
    remaining = Math.max(0, remaining - (Date.now() - startTime));
  };

  const onVisibilityChange = () => {
    if (document.hidden) {
      pauseTimer();
    } else {
      startTimer();
    }
  };

  toast.addEventListener('mouseenter', pauseTimer);
  toast.addEventListener('mouseleave', startTimer);
  document.addEventListener('visibilitychange', onVisibilityChange);
  toast.querySelector('button').addEventListener('click', dismiss);

  startTimer();
}

window.wtToast = showToast;

/**
 * Rewind playlist confirmation modal & async creation flow.
 */
function initRewindPlaylist() {
  const triggerBtn = document.querySelector('[data-rewind-create]');
  const openPlaylistBtn = document.querySelector('[data-rewind-open]');
  const modal = document.querySelector('[data-rewind-modal]');

  if (!triggerBtn || !modal) return;

  const confirmBtn = modal.querySelector('[data-modal-confirm]');
  const cancelBtns = modal.querySelectorAll('[data-modal-cancel]');
  const errorBox = modal.querySelector('[data-modal-error]');
  const labelSpan = confirmBtn?.querySelector('[data-btn-label]');
  const spinnerSpan = confirmBtn?.querySelector('[data-btn-spinner]');
  const endpoint = triggerBtn.getAttribute('data-endpoint');
  let isSubmitting = false;

  const openModal = () => {
    if (errorBox) {
      errorBox.classList.add('hidden');
      errorBox.textContent = '';
    }
    modal.setAttribute('data-open', 'true');
    modal.setAttribute('aria-hidden', 'false');
    confirmBtn?.focus();
  };

  const closeModal = () => {
    if (isSubmitting) return;
    modal.setAttribute('data-open', 'false');
    modal.setAttribute('aria-hidden', 'true');
    triggerBtn.focus();
  };

  const setLoading = (loading) => {
    isSubmitting = loading;
    if (confirmBtn) {
      confirmBtn.disabled = loading;
    }
    if (labelSpan) {
      labelSpan.setAttribute('data-loading', loading ? 'true' : 'false');
    }
    if (spinnerSpan) {
      spinnerSpan.classList.toggle('hidden', !loading);
    }
    cancelBtns.forEach((btn) => {
      btn.disabled = loading;
    });
  };

  triggerBtn.addEventListener('click', (event) => {
    event.preventDefault();
    openModal();
  });

  cancelBtns.forEach((btn) => {
    btn.addEventListener('click', closeModal);
  });

  modal.addEventListener('click', (event) => {
    if (event.target === modal) {
      closeModal();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal.getAttribute('data-open') === 'true') {
      closeModal();
    }
  });

  confirmBtn?.addEventListener('click', async () => {
    if (isSubmitting || !endpoint) return;
    setLoading(true);
    if (errorBox) {
      errorBox.classList.add('hidden');
    }

    try {
      const response = await window.axios.post(endpoint);
      const playlistUrl = response.data?.external_urls?.spotify;

      setLoading(false);
      closeModal();

      triggerBtn.classList.add('hidden');
      if (openPlaylistBtn) {
        if (playlistUrl) {
          openPlaylistBtn.setAttribute('href', playlistUrl);
        }
        openPlaylistBtn.classList.remove('hidden');
      }

      showToast({
        title: 'Playlist created on Spotify',
        description: 'Your Rewind playlist is ready to play.',
        type: 'success',
        action: playlistUrl ? { label: 'Open in Spotify', href: playlistUrl } : null,
      });
    } catch (error) {
      setLoading(false);
      const message =
        error?.response?.data?.message || error?.message || 'Could not create playlist. Please try again.';
      if (errorBox) {
        errorBox.textContent = message;
        errorBox.classList.remove('hidden');
      }
      showToast({
        title: 'Failed to create playlist',
        description: message,
        type: 'error',
      });
    }
  });
}

/**
 * Chart history accordion drawers, "Show all runs" toggles,
 * and instant-subsequent-hover tooltips on SVG trajectory points.
 */
function initChartHistory() {
  // Accordion expand/collapse
  document.querySelectorAll('[data-history-toggle]').forEach((button) => {
    const targetId = button.getAttribute('aria-controls');
    const panel = targetId ? document.getElementById(targetId) : null;
    if (!panel) return;

    button.addEventListener('click', () => {
      const isOpen = panel.getAttribute('data-open') === 'true';
      const next = !isOpen;
      panel.setAttribute('data-open', next ? 'true' : 'false');
      button.setAttribute('aria-expanded', next ? 'true' : 'false');
    });
  });

  // "Show all runs" toggle for long histories (>3 runs)
  document.querySelectorAll('[data-runs-toggle]').forEach((button) => {
    const container = button.closest('[data-runs-container]');
    if (!container) return;

    button.addEventListener('click', () => {
      const expanded = button.getAttribute('aria-expanded') === 'true';
      const next = !expanded;
      button.setAttribute('aria-expanded', next ? 'true' : 'false');

      container.querySelectorAll('[data-run-extra]').forEach((row) => {
        row.classList.toggle('hidden', !next);
      });

      const showLabel = button.getAttribute('data-label-show') || 'Show all runs';
      const hideLabel = button.getAttribute('data-label-hide') || 'Show fewer runs';
      const labelEl = button.querySelector('[data-runs-toggle-label]');
      if (labelEl) {
        labelEl.textContent = next ? hideLabel : showLabel;
      }
    });
  });

  // Origin-aware tooltips on SVG chart points (skip animation on subsequent hovers)
  document.querySelectorAll('[data-chart-graph]').forEach((wrapper) => {
    const tooltip = wrapper.querySelector('[data-chart-tooltip]');
    const posEl = tooltip?.querySelector('[data-tt-pos]');
    const metaEl = tooltip?.querySelector('[data-tt-meta]');
    if (!tooltip || !posEl || !metaEl) return;

    let isTooltipActive = false;
    let hideTimeout = null;

    const showForPoint = (point) => {
      clearTimeout(hideTimeout);

      const container = tooltip.offsetParent || tooltip.parentElement || wrapper;
      const containerRect = container.getBoundingClientRect();
      const pointRect = point.getBoundingClientRect();
      const centerX = pointRect.left + pointRect.width / 2 - containerRect.left;
      const topY = pointRect.top - containerRect.top;

      // Clamp X so tooltip never clips past container edges
      const clampedX = Math.max(56, Math.min(containerRect.width - 56, centerX));

      tooltip.setAttribute('data-instant', isTooltipActive ? 'true' : 'false');
      tooltip.style.left = `${clampedX}px`;
      tooltip.style.top = `${topY}px`;

      const pos = point.getAttribute('data-pos');
      const date = point.getAttribute('data-date');
      const week = point.getAttribute('data-week');
      const isCurrent = point.getAttribute('data-current') === 'true';

      posEl.textContent = `#${pos}${isCurrent ? ' · This week' : ''}`;
      metaEl.textContent = date ? `${date} · Wk ${week}` : `Week ${week}`;

      tooltip.setAttribute('data-visible', 'true');
      isTooltipActive = true;
    };

    const scheduleHide = () => {
      hideTimeout = window.setTimeout(() => {
        tooltip.setAttribute('data-visible', 'false');
        tooltip.setAttribute('data-instant', 'false');
        isTooltipActive = false;
      }, 90);
    };

    wrapper.querySelectorAll('[data-chart-point]').forEach((point) => {
      point.addEventListener('mouseenter', () => showForPoint(point));
      point.addEventListener('focus', () => showForPoint(point));
      point.addEventListener('mouseleave', scheduleHide);
      point.addEventListener('blur', scheduleHide);
    });
  });
}

/**
 * Origin-aware Week Picker popover with year tabs and keyboard support.
 */
function initWeekPicker() {
  const root = document.querySelector('[data-week-picker]');
  if (!root) return;

  const trigger = root.querySelector('[data-week-picker-trigger]');
  const popover = root.querySelector('[data-week-picker-popover]');
  const yearButtons = root.querySelectorAll('[data-year-tab]');
  const yearPanels = root.querySelectorAll('[data-year-panel]');

  if (!trigger || !popover) return;

  const setOpen = (open) => {
    popover.setAttribute('data-open', open ? 'true' : 'false');
    popover.setAttribute('aria-hidden', open ? 'false' : 'true');
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');

    if (open) {
      const activeItem = popover.querySelector('[data-current-week="true"]');
      if (activeItem) {
        activeItem.scrollIntoView({ block: 'nearest' });
      }
    }
  };

  trigger.addEventListener('click', (event) => {
    event.stopPropagation();
    const isOpen = popover.getAttribute('data-open') === 'true';
    setOpen(!isOpen);
  });

  yearButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const selectedYear = btn.getAttribute('data-year-tab');

      yearButtons.forEach((b) => {
        const active = b.getAttribute('data-year-tab') === selectedYear;
        b.setAttribute('aria-selected', active ? 'true' : 'false');
        b.classList.toggle('bg-zinc-900', active);
        b.classList.toggle('text-white', active);
        b.classList.toggle('bg-zinc-100', !active);
        b.classList.toggle('text-zinc-600', !active);
      });

      yearPanels.forEach((panel) => {
        const match = panel.getAttribute('data-year-panel') === selectedYear;
        panel.classList.toggle('hidden', !match);
      });
    });
  });

  document.addEventListener('click', (event) => {
    if (popover.getAttribute('data-open') === 'true' && !root.contains(event.target)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && popover.getAttribute('data-open') === 'true') {
      setOpen(false);
      trigger.focus();
    }
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initRewindPlaylist();
  initChartHistory();
  initWeekPicker();
});
