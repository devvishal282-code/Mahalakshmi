const deferredVideos = document.querySelectorAll('video[data-deferred-autoplay]');

const scrollProgress = document.createElement('div');
scrollProgress.className = 'site-scroll-progress';
scrollProgress.setAttribute('aria-hidden', 'true');
document.body.prepend(scrollProgress);

const updateScrollProgress = () => {
  const scrollableHeight = document.documentElement.scrollHeight - window.innerHeight;
  const progress = scrollableHeight > 0 ? (window.scrollY / scrollableHeight) * 100 : 0;
  scrollProgress.style.setProperty('--scroll-progress', `${Math.min(100, Math.max(0, progress))}%`);
};

updateScrollProgress();
window.addEventListener('scroll', updateScrollProgress, { passive: true });
window.addEventListener('resize', updateScrollProgress, { passive: true });

const startDeferredVideos = () => {
  deferredVideos.forEach((video) => {
    video.querySelectorAll('source[data-src]').forEach((source) => {
      if (source.dataset.src) {
        source.src = source.dataset.src;
        source.removeAttribute('data-src');
      }
    });

    video.autoplay = true;
    video.load();
  });
};

if (deferredVideos.length > 0) {
  if (document.readyState === 'complete') {
    startDeferredVideos();
  } else {
    window.addEventListener('load', startDeferredVideos, { once: true });
  }
}

const updateCategoryLooks = (category) => {
  const section = document.querySelector('[data-category-look-section]');

  if (!section) {
    return;
  }

  const lookCategory = category.theme === 'gold' ? 'jewellery' : 'dresses';

  if (section.dataset.activeLookCategory === lookCategory) {
    return;
  }

  section.dataset.activeLookCategory = lookCategory;
  section.querySelectorAll('[data-category-look-card]').forEach((card) => {
    const title = card.dataset[`${lookCategory}Title`];
    const videoUrl = card.dataset[`${lookCategory}Video`];
    const posterUrl = card.dataset[`${lookCategory}Poster`];
    const video = card.querySelector('video');
    const source = video?.querySelector('source');
    const titleElement = card.querySelector('[data-category-look-title]');

    if (!title || !videoUrl || !posterUrl || !video || !source || !titleElement) {
      return;
    }

    titleElement.textContent = title;
    video.poster = posterUrl;
    video.setAttribute('aria-label', title);

    if (source.hasAttribute('data-src')) {
      source.dataset.src = videoUrl;
    } else {
      source.src = videoUrl;
    }

    video.load();
    const playRequest = video.play();

    playRequest?.catch(() => {});
  });

  section.querySelector('#lookStrip')?.scrollTo({ left: 0, behavior: 'auto' });
};

const strip = document.querySelector('#lookStrip');
const previousButton = document.querySelector('.slide-prev');
const nextButton = document.querySelector('.slide-next');

if (strip) {
    const getSlideWidth = () => {
        const card = strip.querySelector('.look-card');

        if (!card) return 0;

        const gap = Number.parseFloat(getComputedStyle(strip).gap) || 0;
        return card.getBoundingClientRect().width + gap;
    };

    nextButton?.addEventListener('click', () => {
        strip.scrollBy({ left: getSlideWidth(), behavior: 'smooth' });
    });

    previousButton?.addEventListener('click', () => {
        strip.scrollBy({ left: -getSlideWidth(), behavior: 'smooth' });
    });
}

document.querySelectorAll('[data-product-gallery]').forEach((gallery) => {
  const mainImage = gallery.querySelector('[data-product-main-image]');
  const thumbnails = Array.from(gallery.querySelectorAll('[data-gallery-thumbnail]'));
  const thumbnailViewport = gallery.querySelector('[data-thumbnail-viewport]');
  const thumbnailPrevious = gallery.querySelector('[data-thumbnail-previous]');
  const thumbnailNext = gallery.querySelector('[data-thumbnail-next]');
  let activeIndex = Math.max(0, thumbnails.findIndex((thumbnail) => thumbnail.classList.contains('is-active')));
  let transitionTimer;

  const updateThumbnailControls = () => {
    if (!thumbnailViewport) {
      return;
    }

    const maximumScroll = thumbnailViewport.scrollWidth - thumbnailViewport.clientWidth;
    if (thumbnailPrevious) {
      thumbnailPrevious.disabled = thumbnailViewport.scrollLeft <= 2;
    }
    if (thumbnailNext) {
      thumbnailNext.disabled = maximumScroll <= 2 || thumbnailViewport.scrollLeft >= maximumScroll - 2;
    }
  };

  const scrollThumbnailSlider = (direction) => {
    if (!thumbnailViewport) {
      return;
    }

    const thumbnailWidth = thumbnails[0]?.getBoundingClientRect().width || 82;
    thumbnailViewport.scrollBy({ left: direction * (thumbnailWidth + 10) * 3, behavior: 'smooth' });
  };

  const showImage = (index) => {
    if (!mainImage || thumbnails.length === 0) {
      return;
    }

    activeIndex = (index + thumbnails.length) % thumbnails.length;
    const activeThumbnail = thumbnails[activeIndex];
    window.clearTimeout(transitionTimer);
    mainImage.classList.add('is-changing');
    mainImage.src = activeThumbnail.dataset.imageSrc;
    mainImage.alt = activeThumbnail.dataset.imageAlt;
    transitionTimer = window.setTimeout(() => mainImage.classList.remove('is-changing'), 180);
    if (thumbnailViewport) {
      thumbnailViewport.scrollTo({
        left: activeThumbnail.offsetLeft - (thumbnailViewport.clientWidth - activeThumbnail.clientWidth) / 2,
        behavior: 'smooth'
      });
    }

    thumbnails.forEach((thumbnail, thumbnailIndex) => {
      const isActive = thumbnailIndex === activeIndex;
      thumbnail.classList.toggle('is-active', isActive);
      thumbnail.setAttribute('aria-pressed', String(isActive));
    });
  };

  thumbnails.forEach((thumbnail, index) => {
    thumbnail.addEventListener('click', () => showImage(index));
  });
  gallery.querySelector('[data-gallery-previous]')?.addEventListener('click', () => showImage(activeIndex - 1));
  gallery.querySelector('[data-gallery-next]')?.addEventListener('click', () => showImage(activeIndex + 1));
  thumbnailPrevious?.addEventListener('click', () => scrollThumbnailSlider(-1));
  thumbnailNext?.addEventListener('click', () => scrollThumbnailSlider(1));
  thumbnailViewport?.addEventListener('scroll', updateThumbnailControls, { passive: true });
  window.addEventListener('resize', updateThumbnailControls, { passive: true });
  gallery.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') {
      event.preventDefault();
      showImage(activeIndex - 1);
    }

    if (event.key === 'ArrowRight') {
      event.preventDefault();
      showImage(activeIndex + 1);
    }
  });
  updateThumbnailControls();
});

const wishlistStorageKey = 'mahalakshmi-wishlist';

const isSafeWebUrl = (value) => {
  if (typeof value !== 'string' || value.length === 0) {
    return false;
  }

  try {
    const url = new URL(value, window.location.origin);

    return url.protocol === 'http:' || url.protocol === 'https:';
  } catch (error) {
    return false;
  }
};

const isSafeProductUrl = (value) => {
  if (!isSafeWebUrl(value)) {
    return false;
  }

  return new URL(value, window.location.origin).origin === window.location.origin;
};

const loopbackHosts = new Set(['localhost', '127.0.0.1', '0.0.0.0', '[::1]']);

const isEquivalentLoopbackUrl = (url) => {
  const currentUrl = new URL(window.location.href);

  return loopbackHosts.has(url.hostname)
    && loopbackHosts.has(currentUrl.hostname)
    && url.port === currentUrl.port;
};

const legacyWishlistImageReplacements = new Map([
  ['photo-1594633312681-425c7b97ccd1', '/images/storefront/festive-pink.jpg'],
  ['photo-1585488434455-71d9f9322d7c', '/images/storefront/look-soft-textures.jpg'],
  ['photo-1614252369475-531eba835eb1', '/images/storefront/graceful-silhouette.jpg'],
  ['photo-1610030469983-98e550d6193c', '/storage/videos/hero thumbai.png'],
  ['photo-1610652492500-ded49ceeb378', '/images/storefront/graceful-silhouette.jpg'],
  ['photo-1581044777550-4cfa60707c03', '/images/storefront/look-soft-textures.jpg'],
  ['photo-1605763240000-7e93b172d754', '/images/storefront/look-modern-heirloom.jpg'],
  ['photo-1599643478518-a784e5dc4c8f', '/images/storefront/category-jewellery.jpg']
]);

const localizeWishlistImage = (value) => {
  if (!isSafeWebUrl(value)) {
    return null;
  }

  const imageUrl = new URL(value, window.location.origin);
  const replacement = [...legacyWishlistImageReplacements].find(([photoId]) => imageUrl.pathname.includes(photoId));

  if (replacement) {
    return new URL(replacement[1], window.location.origin).href;
  }

  if (isEquivalentLoopbackUrl(imageUrl)) {
    return new URL(`${imageUrl.pathname}${imageUrl.search}`, window.location.origin).href;
  }

  return imageUrl.origin === window.location.origin ? imageUrl.href : null;
};

const readWishlist = () => {
  try {
    const storedWishlist = JSON.parse(window.localStorage.getItem(wishlistStorageKey) || '[]');

    if (!Array.isArray(storedWishlist)) {
      return [];
    }

    return storedWishlist.filter((product) => (
      product
      && typeof product.id === 'string'
      && typeof product.name === 'string'
      && typeof product.image === 'string'
      && localizeWishlistImage(product.image) !== null
      && (typeof product.url === 'undefined' || isSafeProductUrl(product.url))
    )).map((product) => ({
      id: product.id,
      name: product.name,
      image: localizeWishlistImage(product.image),
      alt: typeof product.alt === 'string' ? product.alt : product.name,
      url: isSafeProductUrl(product.url) ? product.url : null
    }));
  } catch (error) {
    console.error('Unable to read the wishlist from browser storage.', error);
    return [];
  }
};

const saveWishlist = (wishlist) => {
  try {
    window.localStorage.setItem(wishlistStorageKey, JSON.stringify(wishlist));
  } catch (error) {
    console.error('Unable to save the wishlist to browser storage.', error);
  }
};

const getWishlistProduct = (button) => {
  const card = button.closest('.product-card, .festive-product-card, .product-detail-summary');
  const title = card?.dataset.productName || card?.querySelector('h1, h2, h3')?.textContent?.trim();
  const image = card?.querySelector('.product-image img, img');
  const imageSource = card?.dataset.productImage || image?.src;
  const productLink = card?.dataset.productUrl || card?.querySelector('a[href]')?.href;

  if (!title || !imageSource) {
    return null;
  }

  return {
    id: card?.dataset.productId || title.toLocaleLowerCase().replace(/\s+/g, ' '),
    name: title,
    image: imageSource,
    alt: image?.alt || title,
    url: isSafeProductUrl(productLink) ? productLink : null
  };
};

const updateWishlistCount = (wishlist) => {
  document.querySelectorAll('[data-wishlist-count]').forEach((count) => {
    count.textContent = String(wishlist.length);
  });
};

const updateWishlistButtons = (wishlist) => {
  const savedProductIds = new Set(wishlist.map((product) => product.id));

  document.querySelectorAll('.heart').forEach((button) => {
    const product = getWishlistProduct(button);

    if (!product) {
      return;
    }

    const isSaved = savedProductIds.has(product.id);
    const icon = button.querySelector('i');

    button.classList.toggle('wishlist-added', isSaved);
    button.setAttribute('aria-pressed', String(isSaved));
    button.setAttribute('aria-label', `${isSaved ? 'Remove' : 'Add'} ${product.name} ${isSaved ? 'from' : 'to'} wishlist`);
    icon?.classList.toggle('fa-solid', isSaved);
    icon?.classList.toggle('fa-regular', !isSaved);
  });
};

const renderWishlistPage = (wishlist) => {
  const grid = document.querySelector('[data-wishlist-grid]');
  const emptyMessage = document.querySelector('[data-wishlist-empty]');

  if (!grid || !emptyMessage) {
    return;
  }

  grid.replaceChildren();
  emptyMessage.hidden = wishlist.length > 0;

  wishlist.forEach((product) => {
    const card = document.createElement('article');
    const media = document.createElement('div');
    const image = document.createElement('img');
    const savedBadge = document.createElement('span');
    const savedBadgeIcon = document.createElement('i');
    const content = document.createElement('div');
    const kicker = document.createElement('p');
    const kickerIcon = document.createElement('i');
    const title = document.createElement('h2');
    const removeButton = document.createElement('button');
    const removeIcon = document.createElement('i');

    card.className = 'festive-product-card wishlist-product-card';
    card.dataset.productId = product.id;
    card.dataset.productName = product.name;
    card.dataset.productImage = product.image;
    if (product.url) {
      card.dataset.productUrl = product.url;
    }
    media.className = 'wishlist-card-media';
    image.src = product.image;
    image.alt = product.alt;
    image.loading = 'lazy';
    savedBadge.className = 'wishlist-card-badge';
    savedBadgeIcon.className = 'fa-solid fa-wand-magic-sparkles';
    savedBadgeIcon.setAttribute('aria-hidden', 'true');
    savedBadge.append(savedBadgeIcon, document.createTextNode(' Saved style'));
    content.className = 'wishlist-card-content';
    kicker.className = 'wishlist-card-kicker';
    kickerIcon.className = 'fa-regular fa-heart';
    kickerIcon.setAttribute('aria-hidden', 'true');
    kicker.append(kickerIcon, document.createTextNode(' Your favourite'));
    title.textContent = product.name;
    removeButton.type = 'button';
    removeButton.className = 'wishlist-card-remove heart wishlist-added';
    removeButton.setAttribute('aria-label', `Remove ${product.name} from wishlist`);
    removeButton.setAttribute('aria-pressed', 'true');
    removeIcon.className = 'fa-solid fa-heart';
    removeIcon.setAttribute('aria-hidden', 'true');
    removeButton.append(removeIcon, document.createTextNode(' Remove'));
    removeButton.addEventListener('click', (event) => {
      event.stopPropagation();
      const updatedWishlist = readWishlist().filter((savedProduct) => savedProduct.id !== product.id);

      saveWishlist(updatedWishlist);
      updateWishlistCount(updatedWishlist);
      renderWishlistPage(updatedWishlist);
    });

    if (product.url) {
      const imageLink = document.createElement('a');
      const titleLink = document.createElement('a');
      const viewLink = document.createElement('a');
      const viewIcon = document.createElement('i');

      imageLink.className = 'wishlist-card-image-link';
      imageLink.href = product.url;
      imageLink.setAttribute('aria-label', `View ${product.name}`);
      titleLink.href = product.url;
      titleLink.textContent = product.name;
      viewLink.className = 'wishlist-card-view';
      viewLink.href = product.url;
      viewLink.append(document.createTextNode('View details'), viewIcon);
      viewIcon.className = 'fa-solid fa-arrow-right';
      viewIcon.setAttribute('aria-hidden', 'true');
      title.replaceChildren(titleLink);
      imageLink.append(image);
      media.append(imageLink, savedBadge, removeButton);
      content.append(kicker, title, viewLink);
    } else {
      const savedNote = document.createElement('p');

      savedNote.className = 'wishlist-card-saved-note';
      savedNote.textContent = 'Saved for later';
      media.append(image, savedBadge, removeButton);
      content.append(kicker, title, savedNote);
    }
    card.append(media, content);
    grid.append(card);
  });
};

document.addEventListener('click', (event) => {
  const button = event.target.closest('.heart');

  if (button) {
    const product = getWishlistProduct(button);

    if (!product) {
      return;
    }

    const wishlist = readWishlist();
    const isSaved = wishlist.some((savedProduct) => savedProduct.id === product.id);
    const updatedWishlist = isSaved
      ? wishlist.filter((savedProduct) => savedProduct.id !== product.id)
      : [...wishlist, product];

    saveWishlist(updatedWishlist);
    updateWishlistCount(updatedWishlist);
    updateWishlistButtons(updatedWishlist);
    renderWishlistPage(updatedWishlist);
  }
});

const initialWishlist = readWishlist();
updateWishlistCount(initialWishlist);
updateWishlistButtons(initialWishlist);
renderWishlistPage(initialWishlist);

const revealObserver = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.add('in-view');
      revealObserver.unobserve(entry.target);
    }
  });
}, { threshold: 0.12 });

document.querySelectorAll('.reveal').forEach((section, sectionIndex) => {
  section.style.setProperty('--reveal-delay', `${Math.min(sectionIndex * 70, 280)}ms`);

  section.querySelectorAll(
    '.look-card, .product-card, .statement-grid > div, .customer-love-card, .journal-grid article'
  ).forEach((item, itemIndex) => {
    item.style.setProperty('--stagger-index', itemIndex);
  });

  revealObserver.observe(section);
});

document.querySelectorAll('a[href]').forEach((link) => {
  const destination = link.getAttribute('href');

  if (
    !destination
    || destination.startsWith('#')
    || destination.startsWith('mailto:')
    || destination.startsWith('tel:')
    || link.target === '_blank'
    || link.origin !== window.location.origin
  ) {
    return;
  }

  link.addEventListener('click', (event) => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return;
    }

    document.body.classList.add('is-leaving');
  });
});

window.addEventListener('pageshow', () => document.body.classList.remove('is-leaving'));

const backTop = document.querySelector('.back-top');
window.addEventListener('scroll', () => backTop.classList.toggle('show', window.scrollY > 500), { passive: true });
backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

document.querySelector('.menu-toggle')?.addEventListener('click', () => {
  document.querySelector('.main-nav').classList.toggle('mobile-open');
});

const categorySwitcherTipStorageKey = 'mahalakshmi-category-switcher-tip-seen';

const hasSeenCategorySwitcherTip = () => {
  try {
    return window.localStorage.getItem(categorySwitcherTipStorageKey) === 'true';
  } catch (error) {
    console.error('Unable to read the category switcher tip state.', error);
    return false;
  }
};

const rememberCategorySwitcherTip = () => {
  try {
    window.localStorage.setItem(categorySwitcherTipStorageKey, 'true');
  } catch (error) {
    console.error('Unable to save the category switcher tip state.', error);
  }
};

const showCategorySwitcherTip = () => {
  const guide = document.querySelector('[data-category-switcher-guide]');
  const tip = guide?.querySelector('[data-category-switcher-tip]');

  if (!guide || !tip || hasSeenCategorySwitcherTip()) {
    return;
  }

  const dismissTip = () => {
    rememberCategorySwitcherTip();
    guide.classList.remove('is-guided');
    tip.classList.remove('is-visible');
    window.setTimeout(() => {
      tip.hidden = true;
    }, 180);
  };

  guide.classList.add('is-guided');
  tip.hidden = false;
  window.requestAnimationFrame(() => tip.classList.add('is-visible'));
  tip.querySelectorAll('[data-category-switcher-tip-dismiss]').forEach((button) => {
    button.addEventListener('click', dismissTip, { once: true });
  });
};

const submitStorefrontSelection = async (endpoint, categoryValue, subcategoryValue = null) => {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

  if (!endpoint || !categoryValue || !csrfToken) {
    throw new Error('The storefront selection request is incomplete.');
  }

  const payload = {
    category: categoryValue,
  };

  if (subcategoryValue) {
    payload.subcategory = subcategoryValue;
  }

  const response = await fetch(endpoint, {
    method: 'POST',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: JSON.stringify(payload),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Storefront selection failed with status ${response.status}`);
  }

  return response.json();
};

const updateSelectedCategoryNavigation = (categoryKey) => {
  const categoryData = document.querySelector('#navigation-category-data');

  if (!categoryData) {
    return false;
  }

  try {
    const categories = JSON.parse(categoryData.textContent);
    const category = categories.find((option) => option.key === categoryKey);

    if (!category) {
      return false;
    }

    document.querySelectorAll('[data-nav-collections]').forEach((link) => {
      link.href = category.collection_url;
    });

    document.querySelectorAll('[data-nav-categories]').forEach((link) => {
      link.href = category.categories_url;
    });

    return true;
  } catch (error) {
    console.error('Unable to update the selected category navigation.', error);
    return false;
  }
};

const initializeSelectedCategoryNavigation = () => {
  const pageCategoryKey = document.querySelector('[data-selected-category-key]')?.dataset.selectedCategoryKey;
  const categoryData = document.querySelector('#navigation-category-data');
  let categories = [];

  try {
    categories = categoryData ? JSON.parse(categoryData.textContent) : [];
  } catch (error) {
    console.error('Unable to read the category navigation.', error);
  }

  const categoryKey = pageCategoryKey || categories.find((category) => category.selected)?.key;

  if (categoryKey && !updateSelectedCategoryNavigation(categoryKey)) {
    return;
  }

  const switcher = document.querySelector('[data-category-switcher]');

  switcher?.querySelectorAll('[data-category-switch-option]').forEach((option) => {
    const isActive = option.dataset.categorySwitchOption === categoryKey;

    option.classList.toggle('is-active', isActive);
    option.setAttribute('aria-pressed', String(isActive));
  });

  if (!switcher || document.querySelector('#category-experience-data')) {
    return;
  }

  switcher.addEventListener('click', async (event) => {
    const option = event.target.closest('[data-category-switch-option]');
    const nextCategoryKey = option?.dataset.categorySwitchOption;

    if (!nextCategoryKey || !option.dataset.categoryDestination || !option.dataset.categoryValue) {
      return;
    }

    option.disabled = true;

    try {
      await submitStorefrontSelection(
        option.dataset.categorySelectionEndpoint,
        option.dataset.categoryValue,
      );
      updateSelectedCategoryNavigation(nextCategoryKey);

      switcher.querySelectorAll('[data-category-switch-option]').forEach((switcherOption) => {
        const isActive = switcherOption === option;

        switcherOption.classList.toggle('is-active', isActive);
        switcherOption.setAttribute('aria-pressed', String(isActive));
      });

      window.location.assign(option.dataset.categoryDestination);
    } catch (error) {
      console.error('Unable to save the selected category.', error);
      option.disabled = false;
    }
  });
};

const initializeCategoryExperience = () => {
  const categoryData = document.querySelector('#category-experience-data');
  const shell = document.querySelector('[data-category-experience-shell]');
  const content = document.querySelector('[data-category-experience-content]');

  if (!categoryData || !shell || !content) {
    return;
  }

  let categories;
  let initialSelection = { category_key: null, subcategory_key: 'all' };

  try {
    categories = JSON.parse(categoryData.textContent);
  } catch (error) {
    console.error('Unable to read category options.', error);
    return;
  }

  if (!Array.isArray(categories) || categories.length === 0) {
    return;
  }

  try {
    const selectionData = document.querySelector('#storefront-selection-data');
    initialSelection = selectionData ? JSON.parse(selectionData.textContent) : initialSelection;
  } catch (error) {
    console.error('Unable to read the saved storefront selection.', error);
  }

  const selector = document.querySelector('[data-category-selector]');
  const selectorError = document.querySelector('[data-category-selector-error]');
  const loader = shell.querySelector('[data-category-loader]');
  const loaderTitle = shell.querySelector('[data-category-loader-title]');
  const loaderMessage = shell.querySelector('[data-category-loader-message]');
  const loadError = shell.querySelector('[data-category-load-error]');
  const switcher = document.querySelector('[data-category-switcher]');
  const switcherOptions = switcher?.querySelectorAll('[data-category-switch-option]') || [];
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let activeCategoryKey = null;
  let activeRequest = null;
  let requestSequence = 0;

  const getCategory = (key) => categories.find((category) => category.key === key);
  const getSubcategory = (category, key) => category?.subcategories?.find((subcategory) => subcategory.key === key);

  const showSelector = () => {
    if (!selector?.open) {
      if (typeof selector?.showModal === 'function') {
        selector.showModal();
      } else {
        selector?.setAttribute('open', '');
      }
    }

    document.body.classList.add('category-selector-open');
  };

  const closeSelector = () => {
    if (selector?.open && typeof selector.close === 'function') {
      selector.close();
    } else {
      selector?.removeAttribute('open');
    }

    document.body.classList.remove('category-selector-open');
  };

  const setLoading = (isLoading, category) => {
    shell.classList.toggle('is-loading', isLoading);
    content.setAttribute('aria-busy', String(isLoading));

    if (loader) {
      loader.hidden = !isLoading;
      loader.setAttribute('aria-hidden', String(!isLoading));
    }

    if (category && isLoading) {
      loaderTitle.textContent = `Opening ${category.name}`;
      loaderMessage.textContent = `Curating the best of ${category.name} for you…`;
    }

    selector?.querySelectorAll('[data-select-category]').forEach((button) => {
      button.disabled = isLoading;
    });
  };

  const updateHero = (category) => {
    const hero = document.querySelector('.hero');
    const eyebrow = hero?.querySelector('[data-category-hero-eyebrow]');
    const title = hero?.querySelector('[data-category-hero-title]');
    const description = hero?.querySelector('[data-category-hero-description]');

    hero?.setAttribute('data-category-theme', category.theme);

    if (eyebrow) {
      eyebrow.textContent = `EXPLORE ${category.name.toLocaleUpperCase()}`;
    }

    if (title) {
      title.textContent = `${category.name}, styled for you.`;
    }

    if (description) {
      description.textContent = category.description;
    }
  };

  const updateSwitcher = () => {
    if (!switcher || !getCategory(activeCategoryKey) || categories.length < 2) {
      if (switcher) {
        switcher.hidden = true;
      }
      return;
    }

    switcher.hidden = false;
    switcherOptions.forEach((option) => {
      const isActive = option.dataset.categorySwitchOption === activeCategoryKey;

      option.classList.toggle('is-active', isActive);
      option.setAttribute('aria-pressed', String(isActive));
    });
  };

  const applyProductEntrance = () => {
    content.querySelectorAll('.product-card').forEach((card, index) => {
      card.style.setProperty('--stagger-index', Math.min(index, 10));
      card.classList.add('category-product-enter');
    });

    updateWishlistButtons(readWishlist());
  };

  const applySubcategoryFilter = (subcategoryKey) => {
    const filterButtons = content.querySelectorAll('[data-subcategory-filter]');
    const productCards = content.querySelectorAll('[data-subcategory-key]');
    const emptyState = content.querySelector('[data-category-empty]');
    const selectedFilter = Array.from(filterButtons).find((button) => button.dataset.subcategoryFilter === subcategoryKey);
    const normalizedKey = selectedFilter ? subcategoryKey : 'all';
    let visibleProducts = 0;

    filterButtons.forEach((button) => {
      const isActive = button.dataset.subcategoryFilter === normalizedKey;
      button.classList.toggle('active', isActive);
      button.setAttribute('aria-pressed', String(isActive));
    });

    productCards.forEach((card) => {
      const isVisible = normalizedKey === 'all' || card.dataset.subcategoryKey === normalizedKey;
      card.hidden = !isVisible;
      visibleProducts += isVisible ? 1 : 0;
    });

    if (emptyState) {
      emptyState.hidden = visibleProducts > 0;
    }

  };

  const parseLegacyCategoryHash = (hash) => {
    if (hash.startsWith('#category-')) {
      return { categoryKey: hash.slice('#category-'.length), subcategoryKey: 'all' };
    }

    if (hash.startsWith('#subcategory-')) {
      const [categoryKey, subcategoryKey] = hash.slice('#subcategory-'.length).split('--');
      return { categoryKey, subcategoryKey: subcategoryKey || 'all' };
    }

    return { categoryKey: null, subcategoryKey: 'all' };
  };

  const loadCategory = async (
    categoryKey,
    subcategoryKey = 'all',
    showSwitcherTipAfterLoad = false,
    persistSelection = false,
  ) => {
    const category = getCategory(categoryKey);

    if (!category) {
      showSelector();
      return;
    }

    activeRequest?.abort();
    activeRequest = new AbortController();
    const currentRequest = ++requestSequence;
    const selectedSubcategory = getSubcategory(category, subcategoryKey);
    const normalizedSubcategoryKey = selectedSubcategory ? selectedSubcategory.key : 'all';

    if (selectorError) {
      selectorError.hidden = true;
    }
    if (loadError) {
      loadError.hidden = true;
    }

    setLoading(true, category);
    content.classList.add('is-changing');

    try {
      if (persistSelection) {
        await submitStorefrontSelection(
          category.selection_endpoint,
          category.value,
          selectedSubcategory?.value,
        );
      }

      const response = await fetch(category.endpoint, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ category: category.value }),
        credentials: 'same-origin',
        signal: activeRequest.signal
      });

      if (!response.ok) {
        throw new Error(`Category request failed with status ${response.status}`);
      }

      const payload = await response.json();

      if (currentRequest !== requestSequence) {
        return;
      }

      if (!reduceMotion.matches) {
        await new Promise((resolve) => window.setTimeout(resolve, 140));
      }

      content.innerHTML = payload.html;
      activeCategoryKey = category.key;
      updateHero(category);
      updateCategoryLooks(category);
      updateSwitcher();
      updateSelectedCategoryNavigation(category.key);
      applyProductEntrance();
      applySubcategoryFilter(normalizedSubcategoryKey);
      closeSelector();

      if (showSwitcherTipAfterLoad) {
        window.setTimeout(showCategorySwitcherTip, reduceMotion.matches ? 0 : 260);
      }
    } catch (error) {
      if (error.name === 'AbortError') {
        return;
      }

      console.error('Unable to switch category.', error);
      const message = `We could not open ${category.name} right now. Please try again.`;

      if (selector?.open && selectorError) {
        selectorError.textContent = message;
        selectorError.hidden = false;
      } else if (loadError) {
        loadError.textContent = message;
        loadError.hidden = false;
      }

      if (!activeCategoryKey) {
        showSelector();
      }
    } finally {
      if (currentRequest === requestSequence) {
        setLoading(false, category);
        content.classList.remove('is-changing');
      }
    }
  };

  selector?.addEventListener('cancel', (event) => event.preventDefault());
  selector?.querySelectorAll('[data-select-category]').forEach((button) => {
    button.addEventListener('click', () => {
      const category = getCategory(button.dataset.selectCategory);

      if (category) {
        loadCategory(button.dataset.selectCategory, 'all', true, true);
      }
    });
  });

  switcher?.addEventListener('click', (event) => {
    const option = event.target.closest('[data-category-switch-option]');
    const nextCategoryKey = option?.dataset.categorySwitchOption;

    if (nextCategoryKey && nextCategoryKey !== activeCategoryKey) {
      loadCategory(nextCategoryKey, 'all', false, true);
    }
  });

  content.addEventListener('click', async (event) => {
    const filter = event.target.closest('[data-subcategory-filter]');

    if (filter) {
      const category = getCategory(activeCategoryKey);

      try {
        await submitStorefrontSelection(
          category.selection_endpoint,
          category.value,
          filter.dataset.subcategoryValue || null,
        );
        applySubcategoryFilter(filter.dataset.subcategoryFilter);
      } catch (error) {
        console.error('Unable to save the selected subcategory.', error);
      }
    }
  });

  const legacySelection = parseLegacyCategoryHash(window.location.hash);

  if (legacySelection.categoryKey) {
    window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}`);
  }

  if (getCategory(legacySelection.categoryKey)) {
    loadCategory(legacySelection.categoryKey, legacySelection.subcategoryKey, false, true);
  } else if (getCategory(initialSelection.category_key)) {
    loadCategory(initialSelection.category_key, initialSelection.subcategory_key);
  } else {
    showSelector();
  }
};

document.addEventListener('DOMContentLoaded', initializeSelectedCategoryNavigation);
document.addEventListener('DOMContentLoaded', initializeCategoryExperience);

document.addEventListener('click', async (event) => {
  const link = event.target.closest('[data-storefront-selection-link]');

  if (!link) {
    return;
  }

  event.preventDefault();
  document.body.classList.remove('is-leaving');

  try {
    await submitStorefrontSelection(
      link.dataset.categorySelectionEndpoint,
      link.dataset.categoryValue,
      link.dataset.subcategoryValue || null,
    );
    window.location.assign(link.href);
  } catch (error) {
    console.error('Unable to open the selected storefront category.', error);
  }
});

const recordStorefrontActivity = (notificationUrl) => {
  if (!notificationUrl) {
    return;
  }

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

  if (!csrfToken) {
    return;
  }

  const payload = new FormData();
  payload.append('_token', csrfToken);

  if (navigator.sendBeacon) {
    navigator.sendBeacon(notificationUrl, payload);
    return;
  }

  fetch(notificationUrl, {
    method: 'POST',
    body: payload,
    credentials: 'same-origin',
    keepalive: true,
  }).catch(() => {});
};

document.addEventListener('click', (event) => {
  const enquiryLink = event.target.closest('[data-whatsapp-enquiry]');

  recordStorefrontActivity(enquiryLink?.dataset.notificationUrl);
});
