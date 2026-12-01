(function () {
  'use strict';
  var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-ed-tab]'));
  var panels = Array.prototype.slice.call(document.querySelectorAll('[data-ed-panel]'));
  if (!tabs.length || !panels.length) return;

  function activate(name, focusTab, updateHash) {
    var selected = tabs.find(function (tab) { return tab.dataset.edTab === name; }) || tabs[0];
    var contentShell = document.querySelector('.ed-content > .ed-shell');
    var bookingRail = document.querySelector('.ed-booking-rail');
    var tabCta = document.querySelector('.ed-tab-cta');
    var isBookingPanel = selected.dataset.edTab === 'participate' || selected.dataset.edTab === 'tickets';
    tabs.forEach(function (tab) {
      var active = tab === selected;
      tab.setAttribute('aria-selected', active ? 'true' : 'false');
      tab.tabIndex = active ? 0 : -1;
    });
    panels.forEach(function (panel) {
      var active = panel.dataset.edPanel === selected.dataset.edTab;
      panel.hidden = !active;
      panel.tabIndex = active ? 0 : -1;
    });
    if (bookingRail) bookingRail.hidden = isBookingPanel;
    if (tabCta) tabCta.hidden = isBookingPanel;
    if (contentShell) contentShell.classList.toggle('ed-rail-hidden', isBookingPanel);
    if (focusTab) selected.focus();
    if (updateHash && history.replaceState) history.replaceState(null, '', '#' + selected.dataset.edTab);
  }

  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () { activate(tab.dataset.edTab, false, true); });
    tab.addEventListener('keydown', function (event) {
      if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft' && event.key !== 'Home' && event.key !== 'End') return;
      event.preventDefault();
      var next = index;
      if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
      if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
      if (event.key === 'Home') next = 0;
      if (event.key === 'End') next = tabs.length - 1;
      activate(tabs[next].dataset.edTab, true, true);
    });
  });

  document.querySelectorAll('[data-ed-open-tab]').forEach(function (control) {
    control.addEventListener('click', function (event) {
      event.preventDefault();
      activate(control.dataset.edOpenTab, false, true);
      document.querySelector('.ed-tabbar').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  var requested = window.location.hash.replace('#', '');
  activate(tabs.some(function (tab) { return tab.dataset.edTab === requested; }) ? requested : tabs[0].dataset.edTab, false, false);
}());
