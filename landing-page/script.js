/**
 * MAUSEWABOOTH LANDING PAGE - INTERACTIVE JAVASCRIPT
 * Implements real-time calendar, color palette switcher, catalog filter,
 * order calculator, portfolio lightbox, and FAQ accordion.
 */

document.addEventListener('DOMContentLoaded', () => {

  /* ==========================================================================
     1. COLOR PALETTE SWITCHER (OPSI A, B, C, D)
     ========================================================================== */
  const paletteModalBackdrop = document.getElementById('paletteModalBackdrop');
  const paletteModalClose = document.getElementById('paletteModalClose');
  const paletteTriggers = document.querySelectorAll('.trigger-palette-modal');
  const paletteOptionCards = document.querySelectorAll('.palette-option-card');
  const toastNotification = document.getElementById('toastNotification');
  const toastText = document.getElementById('toastText');

  const PALETTES = {
    a: { name: 'Opsi A - Bold Event', primary: '#F97316', accent: '#1E1B4B', char: 'Energik & Kreatif (Terpilih)' },
    b: { name: 'Opsi B - Modern Trust', primary: '#2563EB', accent: '#FACC15', char: 'Profesional & Bersih' },
    c: { name: 'Opsi C - Fresh Creative', primary: '#0D9488', accent: '#FB7185', char: 'Fun & UMKM-Friendly' },
    d: { name: 'Opsi D - Premium Dark', primary: '#D4A017', accent: '#111827', char: 'Eksklusif & Korporat' }
  };

  function showToast(message) {
    if (!toastNotification) return;
    toastText.textContent = message;
    toastNotification.classList.add('show');
    setTimeout(() => {
      toastNotification.classList.remove('show');
    }, 2800);
  }

  function applyPalette(themeId, notify = true) {
    const validTheme = ['a', 'b', 'c', 'd'].includes(themeId) ? themeId : 'a';
    document.documentElement.setAttribute('data-theme', validTheme);
    localStorage.setItem('mausewabooth_theme', validTheme);

    // Update active state in modal
    paletteOptionCards.forEach(card => {
      const theme = card.getAttribute('data-theme-val');
      if (theme === validTheme) {
        card.classList.add('active');
      } else {
        card.classList.remove('active');
      }
    });

    // Update floating & nav button dots
    const currentThemeData = PALETTES[validTheme];
    document.querySelectorAll('.active-primary-dot').forEach(el => {
      el.style.backgroundColor = currentThemeData.primary;
    });
    document.querySelectorAll('.active-accent-dot').forEach(el => {
      el.style.backgroundColor = currentThemeData.accent;
    });

    if (notify) {
      showToast(`Palet warna diubah ke: ${currentThemeData.name}`);
    }
  }

  // Load saved theme or default 'a'
  const savedTheme = localStorage.getItem('mausewabooth_theme') || 'a';
  applyPalette(savedTheme, false);

  // Open & Close Palette Modal
  paletteTriggers.forEach(btn => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      paletteModalBackdrop.classList.add('active');
    });
  });

  if (paletteModalClose) {
    paletteModalClose.addEventListener('click', () => {
      paletteModalBackdrop.classList.remove('active');
    });
  }

  paletteModalBackdrop.addEventListener('click', (e) => {
    if (e.target === paletteModalBackdrop) {
      paletteModalBackdrop.classList.remove('active');
    }
  });

  // Palette option card clicks
  paletteOptionCards.forEach(card => {
    card.addEventListener('click', () => {
      const selectedTheme = card.getAttribute('data-theme-val');
      applyPalette(selectedTheme, true);
      setTimeout(() => {
        paletteModalBackdrop.classList.remove('active');
      }, 350);
    });
  });

  /* ==========================================================================
     2. MOBILE NAVBAR TOGGLE (OFF-CANVAS SIDEBAR DRAWER)
     ========================================================================== */
  const navToggleBtn = document.getElementById('navToggleBtn');
  const mainNavMenu = document.getElementById('mainNavMenu');
  const navDrawerBackdrop = document.getElementById('navDrawerBackdrop');
  const drawerCloseBtn = document.getElementById('drawerCloseBtn');

  function openDrawer() {
    if (mainNavMenu) mainNavMenu.classList.add('open');
    if (navDrawerBackdrop) navDrawerBackdrop.classList.add('active');
    document.body.style.overflow = 'hidden';
  }

  function closeDrawer() {
    if (mainNavMenu) mainNavMenu.classList.remove('open');
    if (navDrawerBackdrop) navDrawerBackdrop.classList.remove('active');
    document.body.style.overflow = '';
  }

  if (navToggleBtn) {
    navToggleBtn.addEventListener('click', () => {
      const isOpen = mainNavMenu && mainNavMenu.classList.contains('open');
      if (isOpen) {
        closeDrawer();
      } else {
        openDrawer();
      }
    });
  }

  if (drawerCloseBtn) {
    drawerCloseBtn.addEventListener('click', closeDrawer);
  }

  if (navDrawerBackdrop) {
    navDrawerBackdrop.addEventListener('click', closeDrawer);
  }

  // Close when clicking outside drawer on mobile
  document.addEventListener('click', (e) => {
    if (mainNavMenu && mainNavMenu.classList.contains('open')) {
      if (!mainNavMenu.contains(e.target) && !navToggleBtn.contains(e.target)) {
        closeDrawer();
      }
    }
  });

  // Close when clicking nav links or drawer CTA
  document.querySelectorAll('.nav-link, .drawer-cta').forEach(link => {
    link.addEventListener('click', closeDrawer);
  });

  /* ==========================================================================
     3. PRODUCT DATA & CATALOG FILTERING
     ========================================================================== */
  const PRODUCTS = [
    {
      id: 'bth-001',
      name: 'Booth Modular 2 × 2 m',
      code: 'BTH-001',
      category: 'booth',
      size: '2 × 2 m (Tinggi 2.4 m)',
      pricePerDay: 350000,
      totalStock: 12,
      specs: ['Rangka aluminium kokoh & ringan', 'Panel partisi putih doff siap pasang banner', 'Termasuk 1 meja kasir & 1 kursi staf', 'Instalasi cepat oleh tim logistik'],
      image: 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80',
      badge: 'Stok Fisik 12 Unit'
    },
    {
      id: 'bth-002',
      name: 'Booth Meja Portable 1.5 m',
      code: 'BTH-002',
      category: 'booth',
      size: '1.5 × 0.8 m',
      pricePerDay: 200000,
      totalStock: 8,
      specs: ['Desain ringkas, ideal untuk bazar kuliner', 'Header papan nama tenant acara', 'Rak display 2 susun di bagian dalam', 'Bahan multiplex laminasi rapi'],
      image: 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=800&auto=format&fit=crop&q=80',
      badge: 'Stok Fisik 8 Unit'
    },
    {
      id: 'bdp-001',
      name: 'Backdrop Panggung Standar 3 × 2.5 m',
      code: 'BDP-001',
      category: 'backdrop',
      size: '3 × 2.5 m',
      pricePerDay: 400000,
      totalStock: 6,
      specs: ['Rangka besi hollow rigging stabil', 'Sistem penjepit fleksibel untuk flexi banner', 'Termasuk 2 spotlight LED sorot atas', 'Cocok seminar kampus & gathering'],
      image: 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=800&auto=format&fit=crop&q=80',
      badge: 'Stok Fisik 6 Unit'
    },
    {
      id: 'bdp-002',
      name: 'Backdrop Custom 4 × 3 m',
      code: 'BDP-002',
      category: 'backdrop',
      size: '4 × 3 m',
      pricePerDay: 650000,
      totalStock: 4,
      specs: ['Konstruksi jumbo panggung utama', 'Tersedia slot instalasi backdrop 3D kayu', 'Termasuk 4 unit lampu sorot panggung', 'Pilihan utama wisuda, expo & wedding'],
      image: 'https://images.unsplash.com/photo-1519741497674-611481863552?w=800&auto=format&fit=crop&q=80',
      badge: 'Stok Fisik 4 Unit'
    },
    {
      id: 'tnd-001',
      name: 'Tenda Kerucut Bazar 3 × 3 m',
      code: 'TND-001',
      category: 'paket',
      size: '3 × 3 m',
      pricePerDay: 450000,
      totalStock: 6,
      specs: ['Terpal PVC tebal tahan terik & hujan deras', 'Rangka besi galvanis kokoh anti karat', 'Termasuk 4 sisi penutup samping lepas-pasang', 'Favorit festival outdoor kampus'],
      image: 'https://images.unsplash.com/photo-1533174072545-7a4b6ad7a6c3?w=800&auto=format&fit=crop&q=80',
      badge: 'Stok Fisik 6 Unit'
    },
    {
      id: 'pkt-001',
      name: 'Paket Bazar Hemat (Meja + 2 Kursi)',
      code: 'PKT-001',
      category: 'paket',
      size: 'Meja 120cm + Kursi Lipat',
      pricePerDay: 120000,
      totalStock: 20,
      specs: ['1 Meja panjang lipat 120 × 60 cm', '2 Kursi lipat busa nyaman', '1 Lampu penerangan 15W + kabel roll 5m', 'Solusi hemat tenant festival sekolah'],
      image: 'https://images.unsplash.com/photo-1517457373958-b7bdd4587205?w=800&auto=format&fit=crop&q=80',
      badge: 'Stok Fisik 20 Paket'
    }
  ];

  const catalogGrid = document.getElementById('catalogGrid');
  const catalogFilterButtons = document.querySelectorAll('.filter-btn');

  function renderCatalog(filter = 'all') {
    if (!catalogGrid) return;
    catalogGrid.innerHTML = '';

    const filtered = filter === 'all' ? PRODUCTS : PRODUCTS.filter(p => p.category === filter);

    filtered.forEach(p => {
      const card = document.createElement('div');
      card.className = 'product-card';
      card.innerHTML = `
        <div class="product-image-wrap">
          <img src="${p.image}" alt="${p.name}" loading="lazy">
          <span class="product-stock-badge badge badge-available">
            <span class="dot-status available"></span> ${p.badge}
          </span>
          <span class="product-category-badge">${p.category.toUpperCase()}</span>
        </div>
        <div class="product-body">
          <div class="product-code">${p.code}</div>
          <h3 class="product-title">${p.name}</h3>
          <div class="product-size">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 3H3v18h18V3zM9 3v18M3 9h18"/></svg>
            ${p.size}
          </div>
          <ul class="product-specs">
            ${p.specs.map(s => `<li>${s}</li>`).join('')}
          </ul>
          <div class="product-footer">
            <div class="product-price-box">
              <span class="price-unit">Mulai dari</span>
              <span class="price-amount">Rp${p.pricePerDay.toLocaleString('id-ID')}</span>
              <span class="price-unit">/ unit / hari</span>
            </div>
            <button class="btn btn-primary btn-sm btn-select-product" data-product-id="${p.id}">
              Cek Tanggal
            </button>
          </div>
        </div>
      `;
      catalogGrid.appendChild(card);
    });

    // Attach click listeners to "Cek Tanggal"
    catalogGrid.querySelectorAll('.btn-select-product').forEach(btn => {
      btn.addEventListener('click', () => {
        const prodId = btn.getAttribute('data-product-id');
        selectUnitInCalendar(prodId);
      });
    });
  }

  // Initial catalog render
  renderCatalog('all');

  catalogFilterButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      catalogFilterButtons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const cat = btn.getAttribute('data-filter');
      renderCatalog(cat);
    });
  });

  /* ==========================================================================
     4. REAL-TIME CALENDAR AVAILABILITY & SKELETON LOADER (NFQ01, F01)
     ========================================================================== */
  const calendarUnitSelect = document.getElementById('calendarUnitSelect');
  const calendarMonthLabel = document.getElementById('calendarMonthLabel');
  const calendarGridDates = document.getElementById('calendarGridDates');
  const calendarSkeleton = document.getElementById('calendarSkeleton');
  const prevMonthBtn = document.getElementById('prevMonthBtn');
  const nextMonthBtn = document.getElementById('nextMonthBtn');

  // Summary elements
  const summaryUnitName = document.getElementById('summaryUnitName');
  const summaryDates = document.getElementById('summaryDates');
  const summaryDuration = document.getElementById('summaryDuration');
  const summaryDailyRate = document.getElementById('summaryDailyRate');
  const summarySubtotal = document.getElementById('summarySubtotal');
  const summaryDp = document.getElementById('summaryDp');
  const btnBookNow = document.getElementById('btnBookNow');

  // Calendar State (Default: November 2026 as per workspace timeline)
  let currentYear = 2026;
  let currentMonth = 10; // 0-indexed: 10 = November
  let activeUnitId = 'bth-001';
  let selectedStartDate = 14;
  let selectedEndDate = 16;

  // Mock booked dates per unit (reproducing double booking prevention)
  const UNIT_BOOKINGS = {
    'bth-001': {
      fullyBooked: [5, 6, 20, 21, 28],
      lowStock: [7, 12, 13, 27] // 1-2 units left
    },
    'bth-002': {
      fullyBooked: [1, 2, 18, 19],
      lowStock: [8, 9, 22]
    },
    'bdp-001': {
      fullyBooked: [10, 11, 24, 25],
      lowStock: [3, 4, 15]
    },
    'bdp-002': {
      fullyBooked: [7, 8, 21, 22],
      lowStock: [14, 28]
    },
    'tnd-001': {
      fullyBooked: [14, 15],
      lowStock: [6, 20]
    },
    'pkt-001': {
      fullyBooked: [30],
      lowStock: [13, 14, 27]
    }
  };

  const MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  function getDaysInMonth(year, month) {
    return new Date(year, month + 1, 0).getDate();
  }

  function getFirstDayIndex(year, month) {
    // 0 = Sunday, we want 0 = Monday
    let day = new Date(year, month, 1).getDay();
    return day === 0 ? 6 : day - 1;
  }

  function renderCalendar() {
    if (!calendarGridDates) return;

    calendarMonthLabel.textContent = `${MONTH_NAMES[currentMonth]} ${currentYear}`;
    calendarGridDates.innerHTML = '';

    const daysCount = getDaysInMonth(currentYear, currentMonth);
    const startOffset = getFirstDayIndex(currentYear, currentMonth);
    const bookingInfo = UNIT_BOOKINGS[activeUnitId] || { fullyBooked: [], lowStock: [] };
    const unitObj = PRODUCTS.find(p => p.id === activeUnitId) || PRODUCTS[0];

    // Empty lead cells
    for (let i = 0; i < startOffset; i++) {
      const emptyCell = document.createElement('div');
      emptyCell.className = 'date-cell empty';
      calendarGridDates.appendChild(emptyCell);
    }

    // Date cells
    for (let day = 1; day <= daysCount; day++) {
      const cell = document.createElement('div');
      cell.className = 'date-cell';

      const isFullyBooked = bookingInfo.fullyBooked.includes(day);
      const isLowStock = bookingInfo.lowStock.includes(day);

      let statusClass = 'status-available';
      let statusText = `${unitObj.totalStock} unit`;

      if (isFullyBooked) {
        statusClass = 'status-danger';
        statusText = 'Penuh';
      } else if (isLowStock) {
        statusClass = 'status-warning';
        statusText = 'Sisa 2 unit';
      }

      cell.classList.add(statusClass);

      // Range check
      if (selectedStartDate && selectedEndDate && day >= selectedStartDate && day <= selectedEndDate) {
        if (day === selectedStartDate || day === selectedEndDate) {
          cell.classList.add('selected');
        } else {
          cell.classList.add('in-range');
        }
      } else if (selectedStartDate && day === selectedStartDate && !selectedEndDate) {
        cell.classList.add('selected');
      }

      cell.innerHTML = `
        <span class="date-number">${day}</span>
        <span class="date-status-text">${statusText}</span>
      `;

      if (!isFullyBooked) {
        cell.addEventListener('click', () => handleDateClick(day));
      }

      calendarGridDates.appendChild(cell);
    }

    updateSummary();
  }

  function handleDateClick(day) {
    if (!selectedStartDate || (selectedStartDate && selectedEndDate)) {
      // First click: reset and set start
      selectedStartDate = day;
      selectedEndDate = null;
    } else if (selectedStartDate && !selectedEndDate) {
      if (day < selectedStartDate) {
        selectedStartDate = day;
      } else {
        selectedEndDate = day;
      }
    }
    renderCalendar();
  }

  function updateSummary() {
    const unitObj = PRODUCTS.find(p => p.id === activeUnitId) || PRODUCTS[0];
    summaryUnitName.textContent = unitObj.name;
    summaryDailyRate.textContent = `Rp${unitObj.pricePerDay.toLocaleString('id-ID')}`;

    if (selectedStartDate && selectedEndDate) {
      const duration = (selectedEndDate - selectedStartDate) + 1;
      summaryDates.textContent = `${selectedStartDate} - ${selectedEndDate} ${MONTH_NAMES[currentMonth]} ${currentYear}`;
      summaryDuration.textContent = `${duration} Hari`;

      const total = duration * unitObj.pricePerDay;
      const dp = Math.round(total * 0.5);

      summarySubtotal.textContent = `Rp${total.toLocaleString('id-ID')}`;
      summaryDp.textContent = `Rp${dp.toLocaleString('id-ID')} (50%)`;
      btnBookNow.disabled = false;
      btnBookNow.textContent = `Pesan Sekarang · Rp${total.toLocaleString('id-ID')}`;
    } else if (selectedStartDate) {
      summaryDates.textContent = `${selectedStartDate} ${MONTH_NAMES[currentMonth]} ${currentYear} (Pilih tgl selesai)`;
      summaryDuration.textContent = `1 Hari`;
      const total = unitObj.pricePerDay;
      const dp = Math.round(total * 0.5);
      summarySubtotal.textContent = `Rp${total.toLocaleString('id-ID')}`;
      summaryDp.textContent = `Rp${dp.toLocaleString('id-ID')}`;
      btnBookNow.disabled = false;
      btnBookNow.textContent = `Pesan Sekarang · Rp${total.toLocaleString('id-ID')}`;
    } else {
      summaryDates.textContent = 'Belum dipilih';
      summaryDuration.textContent = '0 Hari';
      summarySubtotal.textContent = 'Rp0';
      summaryDp.textContent = 'Rp0';
      btnBookNow.disabled = true;
      btnBookNow.textContent = 'Pilih Tanggal Dahulu';
    }
  }

  // Skeleton loading simulation (NFQ01: 2-3 sec target, fast feedback)
  function simulateSkeletonReload() {
    if (!calendarSkeleton || !calendarGridDates) {
      renderCalendar();
      return;
    }
    calendarGridDates.style.display = 'none';
    calendarSkeleton.style.display = 'grid';

    setTimeout(() => {
      calendarSkeleton.style.display = 'none';
      calendarGridDates.style.display = 'grid';
      renderCalendar();
    }, 320);
  }

  function selectUnitInCalendar(unitId) {
    activeUnitId = unitId;
    if (calendarUnitSelect) {
      calendarUnitSelect.value = unitId;
    }
    // Scroll to calendar
    const calSection = document.getElementById('kalender-stok');
    if (calSection) {
      calSection.scrollIntoView({ behavior: 'smooth' });
    }
    simulateSkeletonReload();
  }

  if (calendarUnitSelect) {
    calendarUnitSelect.addEventListener('change', (e) => {
      activeUnitId = e.target.value;
      simulateSkeletonReload();
    });
  }

  if (prevMonthBtn && nextMonthBtn) {
    prevMonthBtn.addEventListener('click', () => {
      if (currentMonth === 0) {
        currentMonth = 11;
        currentYear--;
      } else {
        currentMonth--;
      }
      simulateSkeletonReload();
    });

    nextMonthBtn.addEventListener('click', () => {
      if (currentMonth === 11) {
        currentMonth = 0;
        currentYear++;
      } else {
        currentMonth++;
      }
      simulateSkeletonReload();
    });
  }

  // Initial Calendar load
  renderCalendar();

  /* ==========================================================================
     5. HERO QUICK CHECK FORM (F01)
     ========================================================================== */
  const quickCheckForm = document.getElementById('quickCheckForm');
  if (quickCheckForm) {
    quickCheckForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const heroCategory = document.getElementById('quickCategory').value;
      const heroStartDate = document.getElementById('quickStartDate').value;
      const heroEndDate = document.getElementById('quickEndDate').value;

      // Match unit
      let matchedUnit = 'bth-001';
      if (heroCategory === 'booth-meja') matchedUnit = 'bth-002';
      if (heroCategory === 'backdrop') matchedUnit = 'bdp-001';
      if (heroCategory === 'tenda') matchedUnit = 'tnd-001';

      if (heroStartDate) {
        const startDay = new Date(heroStartDate).getDate();
        selectedStartDate = startDay;
      }
      if (heroEndDate) {
        const endDay = new Date(heroEndDate).getDate();
        selectedEndDate = endDay;
      }

      selectUnitInCalendar(matchedUnit);
      showToast('Ketersediaan unit dimuat di kalender!');
    });
  }

  /* ==========================================================================
     6. FAST BOOKING MODAL (F02, 5-STEP SIMULATION)
     ========================================================================== */
  const orderModalBackdrop = document.getElementById('orderModalBackdrop');
  const orderModalClose = document.getElementById('orderModalClose');
  const orderForm = document.getElementById('orderForm');
  const orderSuccessBox = document.getElementById('orderSuccessBox');

  if (btnBookNow) {
    btnBookNow.addEventListener('click', () => {
      const unitObj = PRODUCTS.find(p => p.id === activeUnitId) || PRODUCTS[0];
      const duration = selectedStartDate && selectedEndDate ? (selectedEndDate - selectedStartDate) + 1 : 1;
      const total = duration * unitObj.pricePerDay;
      const dp = Math.round(total * 0.5);

      document.getElementById('modalOrderUnit').textContent = unitObj.name;
      document.getElementById('modalOrderDates').textContent = `${selectedStartDate || 14} - ${selectedEndDate || 16} ${MONTH_NAMES[currentMonth]} ${currentYear} (${duration} Hari)`;
      document.getElementById('modalOrderTotal').textContent = `Rp${total.toLocaleString('id-ID')}`;
      document.getElementById('modalOrderDp').textContent = `Rp${dp.toLocaleString('id-ID')} (DP 50%)`;

      orderSuccessBox.style.display = 'none';
      orderForm.style.display = 'flex';
      orderModalBackdrop.classList.add('active');
    });
  }

  if (orderModalClose) {
    orderModalClose.addEventListener('click', () => {
      orderModalBackdrop.classList.remove('active');
    });
  }

  if (orderModalBackdrop) {
    orderModalBackdrop.addEventListener('click', (e) => {
      if (e.target === orderModalBackdrop) {
        orderModalBackdrop.classList.remove('active');
      }
    });
  }

  if (orderForm) {
    orderForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const clientName = document.getElementById('orderClientName').value;
      const eventName = document.getElementById('orderEventName').value;
      const randInv = 'INV-' + Math.floor(100000 + Math.random() * 900000);

      document.getElementById('successClientName').textContent = clientName;
      document.getElementById('successEventName').textContent = eventName;
      document.getElementById('successInvCode').textContent = randInv;

      orderForm.style.display = 'none';
      orderSuccessBox.style.display = 'block';
    });
  }

  /* ==========================================================================
     7. PORTFOLIO FILTER & LIGHTBOX
     ========================================================================== */
  const portfolioFilterBtns = document.querySelectorAll('.portfolio-filter-btn');
  const portfolioItems = document.querySelectorAll('.portfolio-item');
  const lightboxModal = document.getElementById('lightboxModal');
  const lightboxImg = document.getElementById('lightboxImg');
  const lightboxTitle = document.getElementById('lightboxTitle');
  const lightboxCategory = document.getElementById('lightboxCategory');
  const lightboxClose = document.getElementById('lightboxClose');

  portfolioFilterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      portfolioFilterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const cat = btn.getAttribute('data-portfolio-filter');

      portfolioItems.forEach(item => {
        const itemCat = item.getAttribute('data-category');
        if (cat === 'all' || itemCat === cat) {
          item.style.display = 'block';
        } else {
          item.style.display = 'none';
        }
      });
    });
  });

  portfolioItems.forEach(item => {
    item.addEventListener('click', () => {
      const img = item.querySelector('img').src;
      const title = item.querySelector('.portfolio-title').textContent;
      const tag = item.querySelector('.portfolio-tag').textContent;

      lightboxImg.src = img;
      lightboxTitle.textContent = title;
      lightboxCategory.textContent = tag;
      lightboxModal.classList.add('active');
    });
  });

  if (lightboxClose) {
    lightboxClose.addEventListener('click', () => {
      lightboxModal.classList.remove('active');
    });
  }

  if (lightboxModal) {
    lightboxModal.addEventListener('click', (e) => {
      if (e.target === lightboxModal) {
        lightboxModal.classList.remove('active');
      }
    });
  }

  /* ==========================================================================
     8. FAQ ACCORDION
     ========================================================================== */
  const faqItems = document.querySelectorAll('.faq-item');

  faqItems.forEach(item => {
    const questionBtn = item.querySelector('.faq-question');
    questionBtn.addEventListener('click', () => {
      const isActive = item.classList.contains('active');

      // Close other FAQs
      faqItems.forEach(otherItem => {
        if (otherItem !== item) {
          otherItem.classList.remove('active');
        }
      });

      // Toggle current
      item.classList.toggle('active', !isActive);
    });
  });

  /* ==========================================================================
     9. TESTIMONIAL CAROUSEL
     ========================================================================== */
  const testimonialCards = document.querySelectorAll('.testimonial-card');
  let currentTestimonialIdx = 0;

  // Subtle auto highlight or animation
  setInterval(() => {
    testimonialCards.forEach((c, i) => {
      if (i === currentTestimonialIdx) {
        c.style.borderColor = 'var(--primary)';
        c.style.boxShadow = 'var(--shadow-md)';
      } else {
        c.style.borderColor = 'var(--border-color)';
        c.style.boxShadow = 'var(--shadow-sm)';
      }
    });
    currentTestimonialIdx = (currentTestimonialIdx + 1) % testimonialCards.length;
  }, 4000);

});
