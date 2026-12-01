(function () {
  'use strict';

  var loader = document.getElementById('bc-preloader');
  if (!loader || !loader.hasAttribute('data-wildlife-loader')) return;

  var params = new URLSearchParams(window.location.search);
  var forcePreview = params.get('wildlife-loader') === '1';
  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var alreadySeen = false;
  var legacyClassGuard = null;

  try {
    alreadySeen = sessionStorage.getItem('ci-wildlife-loader-seen-v3') === '1';
  } catch (ignore) {}

  function dismiss(immediate) {
    document.body.classList.remove('wl-loader-lock');
    loader.setAttribute('aria-hidden', 'true');
    loader.setAttribute('data-wildlife-loader', 'complete');
    if (legacyClassGuard) legacyClassGuard.disconnect();
    loader.classList.add('wl-complete', 'loaded');
    if (immediate) loader.style.display = 'none';
    try { sessionStorage.setItem('ci-wildlife-loader-seen-v3', '1'); } catch (ignore) {}
    window.dispatchEvent(new CustomEvent('conscious:wildlife-loader-complete'));
  }

  if (alreadySeen && !forcePreview) {
    dismiss(true);
    return;
  }

  document.body.classList.add('wl-loader-lock');
  loader.setAttribute('data-wildlife-loader', 'active');
  loader.classList.remove('loaded', 'wl-complete');
  if (window.MutationObserver) {
    legacyClassGuard = new MutationObserver(function () {
      if (loader.getAttribute('data-wildlife-loader') === 'active' && loader.classList.contains('loaded')) {
        loader.classList.remove('loaded');
      }
    });
    legacyClassGuard.observe(loader, { attributes: true, attributeFilter: ['class'] });
  }
  loader.innerHTML = [
    '<div class="wl-stage" aria-hidden="true">',
      '<div class="wl-sun"></div>',
      '<canvas class="wl-canvas"></canvas>',
    '</div>',
    '<div class="wl-interface">',
      '<div class="wl-brand">',
        '<img src="/conscious/assets/images/symbol.png" alt="">',
        '<span class="wl-brand-copy"><strong>Conscious India</strong><span>Life in every choice</span></span>',
      '</div>',
      '<div class="wl-status" aria-live="polite">',
        '<p class="wl-kicker">A living marketplace</p>',
        '<p class="wl-title">Growing a more conscious world</p>',
        '<div class="wl-progress-shell" aria-hidden="true"><div class="wl-progress-bar"></div></div>',
        '<div class="wl-progress-meta"><span class="wl-progress-number">0%</span><span class="wl-message">Planting roots</span></div>',
      '</div>',
    '</div>',
    '<button class="wl-skip" type="button">Skip animation</button>'
  ].join('');

  var skip = loader.querySelector('.wl-skip');
  skip.addEventListener('click', function () { dismiss(false); });

  if ((reducedMotion && !forcePreview) || !window.gsap) {
    window.setTimeout(function () { dismiss(false); }, reducedMotion ? 650 : 900);
    return;
  }

  if (!window.THREE) {
    var libraryChecks = 0;
    var libraryTimer = window.setInterval(function () {
      libraryChecks += 1;
      if (window.THREE) {
        window.clearInterval(libraryTimer);
        startExperience();
      } else if (libraryChecks >= 24) {
        window.clearInterval(libraryTimer);
        dismiss(false);
      }
    }, 100);
    return;
  }

  startExperience();

  function startExperience() {
  var THREE = window.THREE;
  var gsap = window.gsap;
  var canvas = loader.querySelector('.wl-canvas');
  var progressBar = loader.querySelector('.wl-progress-bar');
  var progressNumber = loader.querySelector('.wl-progress-number');
  var message = loader.querySelector('.wl-message');
  var progressState = { value: 0 };
  var stopped = false;

  var renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: true, powerPreference: 'high-performance' });
  } catch (error) {
    window.setTimeout(function () { dismiss(false); }, 800);
    return;
  }

  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
  renderer.outputEncoding = THREE.sRGBEncoding;
  renderer.setClearColor(0x000000, 0);

  var scene = new THREE.Scene();
  scene.fog = new THREE.FogExp2(0xdce7d5, 0.035);
  var camera = new THREE.OrthographicCamera(-9, 9, 6, -6, 0.1, 100);
  camera.position.set(0, 2.4, 24);
  camera.lookAt(0, 1.2, 0);

  scene.add(new THREE.HemisphereLight(0xfff4cf, 0x355440, 1.05));
  var sunLight = new THREE.DirectionalLight(0xffd88a, .85);
  sunLight.position.set(-5, 9, 10);
  scene.add(sunLight);

  var palette = {
    bark: new THREE.MeshStandardMaterial({ color: 0x3f2718, roughness: .92, flatShading: true }),
    barkLight: new THREE.MeshStandardMaterial({ color: 0x6b4229, roughness: .9, flatShading: true }),
    leaf: new THREE.MeshStandardMaterial({ color: 0x375d35, roughness: .95, flatShading: true }),
    leafLight: new THREE.MeshStandardMaterial({ color: 0x688348, roughness: .95, flatShading: true }),
    leafGold: new THREE.MeshStandardMaterial({ color: 0xa58b3f, roughness: .95, flatShading: true }),
    cream: new THREE.MeshStandardMaterial({ color: 0xf5e5bc, roughness: .88, flatShading: true }),
    clay: new THREE.MeshStandardMaterial({ color: 0xae4429, roughness: .88, flatShading: true }),
    charcoal: new THREE.MeshStandardMaterial({ color: 0x25352b, roughness: .9, flatShading: true }),
    ochre: new THREE.MeshStandardMaterial({ color: 0xc48a35, roughness: .9, flatShading: true }),
    grey: new THREE.MeshStandardMaterial({ color: 0x718079, roughness: .95, flatShading: true })
  };

  function mesh(geometry, material, position, scale) {
    var item = new THREE.Mesh(geometry, material);
    if (position) item.position.set(position[0], position[1], position[2] || 0);
    if (scale) item.scale.set(scale[0], scale[1], scale[2]);
    return item;
  }

  function branchBetween(a, b, r1, r2, material) {
    var start = new THREE.Vector3(a[0], a[1], a[2] || 0);
    var end = new THREE.Vector3(b[0], b[1], b[2] || 0);
    var direction = new THREE.Vector3().subVectors(end, start);
    var part = new THREE.Mesh(
      new THREE.CylinderGeometry(r2, r1, direction.length(), 7, 1, false),
      material || palette.bark
    );
    part.position.copy(start).add(end).multiplyScalar(.5);
    part.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), direction.clone().normalize());
    return part;
  }

  var world = new THREE.Group();
  world.position.y = -2.1;
  scene.add(world);

  var ground = mesh(new THREE.CircleGeometry(6.4, 64), new THREE.MeshBasicMaterial({ color: 0x42633d, transparent: true, opacity: .42 }), [0, -.12, -1], [1, .23, 1]);
  ground.rotation.x = -Math.PI / 2;
  world.add(ground);

  var tree = new THREE.Group();
  tree.name = 'tree';
  world.add(tree);

  var trunk = mesh(new THREE.CylinderGeometry(.72, 1.12, 6.1, 9, 4, false), palette.bark, [0, 2.85, 0]);
  tree.add(trunk);
  tree.add(branchBetween([-.35, .2, .05], [-2.3, -.05, .2], .32, .05, palette.bark));
  tree.add(branchBetween([.25, .18, .05], [2.5, -.12, .3], .32, .05, palette.bark));
  tree.add(branchBetween([-.15, 4.4, 0], [-3.5, 6.15, -.1], .42, .14, palette.bark));
  tree.add(branchBetween([.15, 4.55, .05], [3.6, 6.05, .05], .42, .13, palette.bark));
  tree.add(branchBetween([-.05, 4.9, -.05], [-1.35, 7.45, .1], .34, .1, palette.barkLight));
  tree.add(branchBetween([.08, 4.85, .05], [1.55, 7.6, -.15], .34, .1, palette.barkLight));
  tree.add(branchBetween([-2.05, 5.45, 0], [-4.65, 6.8, .1], .23, .06, palette.bark));
  tree.add(branchBetween([2.1, 5.35, 0], [4.75, 6.7, .1], .23, .06, palette.bark));
  tree.add(branchBetween([-1.05, 6.8, 0], [-3.0, 8.0, -.1], .18, .05, palette.barkLight));
  tree.add(branchBetween([1.05, 6.85, 0], [3.05, 8.0, -.1], .18, .05, palette.barkLight));

  var rootAngles = [-2.75, -2.15, -1.5, -.65, .35, 1.2, 2.25, 2.85];
  rootAngles.forEach(function (angle, index) {
    var x = Math.cos(angle) * (2.2 + (index % 2) * .55);
    var z = Math.sin(angle) * .75;
    tree.add(branchBetween([0, .35, 0], [x, -.05, z], .25, .035, index % 2 ? palette.barkLight : palette.bark));
  });

  var crowns = new THREE.Group();
  tree.add(crowns);
  var crownData = [
    [-3.9, 7.05, 0, 1.65], [-2.35, 7.8, -.1, 1.8], [-.65, 8.25, 0, 2],
    [1.15, 8.2, -.1, 2], [2.9, 7.75, 0, 1.8], [4.15, 6.95, .1, 1.55],
    [-2.8, 6.65, .4, 1.65], [-1.25, 7.05, .55, 1.75], [.65, 7.15, .55, 1.8], [2.35, 6.75, .45, 1.75]
  ];
  crownData.forEach(function (d, index) {
    var crown = mesh(new THREE.IcosahedronGeometry(1, 2), index % 4 === 0 ? palette.leafGold : (index % 2 ? palette.leafLight : palette.leaf), [d[0], d[1], d[2]], [d[3], d[3] * .74, d[3] * .72]);
    crown.rotation.set(index * .17, index * .31, index * .09);
    crowns.add(crown);
  });

  function createBird(color, scale) {
    var bird = new THREE.Group();
    bird.userData.wings = [];
    var body = mesh(new THREE.SphereGeometry(.28, 10, 8), color || palette.clay, [0, 0, 0], [1.15, .72, .72]);
    body.rotation.z = -.2;
    bird.add(body);
    bird.add(mesh(new THREE.SphereGeometry(.18, 10, 8), palette.charcoal, [.3, .13, 0]));
    var beak = mesh(new THREE.ConeGeometry(.08, .24, 4), palette.ochre, [.49, .12, 0]);
    beak.rotation.z = -Math.PI / 2;
    bird.add(beak);
    [-1, 1].forEach(function (side) {
      var wing = mesh(new THREE.ConeGeometry(.22, .62, 3), color || palette.clay, [-.06, .02, side * .17], [1, 1, .4]);
      wing.rotation.set(side * .7, 0, side * .18);
      wing.userData.side = side;
      bird.userData.wings.push(wing);
      bird.add(wing);
    });
    bird.scale.setScalar(scale || 1);
    return bird;
  }

  function createDeer() {
    var animal = new THREE.Group();
    animal.add(mesh(new THREE.SphereGeometry(.55, 10, 8), palette.ochre, [0, .72, 0], [1.45, .72, .62]));
    animal.add(branchBetween([.55, .72, 0], [.82, 1.48, 0], .16, .11, palette.ochre));
    animal.add(mesh(new THREE.SphereGeometry(.25, 9, 7), palette.ochre, [.86, 1.55, 0], [1.1, .7, .66]));
    [[-.48,.55],[-.1,.55],[.38,.55],[.62,.55]].forEach(function (p) { animal.add(branchBetween([p[0], p[1], 0], [p[0] + .04, -.02, 0], .055, .035, palette.charcoal)); });
    animal.add(branchBetween([.78, 1.72, 0], [.66, 2.06, 0], .025, .012, palette.bark));
    animal.add(branchBetween([.9, 1.72, 0], [1.02, 2.05, 0], .025, .012, palette.bark));
    return animal;
  }

  function createElephant() {
    var animal = new THREE.Group();
    animal.add(mesh(new THREE.SphereGeometry(.65, 12, 9), palette.grey, [0, .78, 0], [1.38, .88, .75]));
    animal.add(mesh(new THREE.SphereGeometry(.43, 12, 9), palette.grey, [.72, .93, 0], [1, 1, .9]));
    animal.add(mesh(new THREE.SphereGeometry(.32, 10, 8), palette.grey, [.68, .98, .28], [1, 1.25, .25]));
    animal.add(mesh(new THREE.SphereGeometry(.32, 10, 8), palette.grey, [.68, .98, -.28], [1, 1.25, .25]));
    animal.add(branchBetween([.98, .82, 0], [1.12, .05, 0], .12, .055, palette.grey));
    [[-.48,.55],[-.08,.55],[.35,.55],[.65,.55]].forEach(function (p) { animal.add(branchBetween([p[0], p[1], 0], [p[0], -.02, 0], .09, .075, palette.grey)); });
    return animal;
  }

  function createRabbit() {
    var animal = new THREE.Group();
    animal.add(mesh(new THREE.SphereGeometry(.35, 10, 8), palette.cream, [0, .3, 0], [1.25, .88, .8]));
    animal.add(mesh(new THREE.SphereGeometry(.22, 10, 8), palette.cream, [.42, .52, 0]));
    animal.add(mesh(new THREE.CylinderGeometry(.045, .075, .38, 7), palette.cream, [.34, .88, .09]));
    animal.add(mesh(new THREE.CylinderGeometry(.045, .075, .38, 7), palette.cream, [.48, .88, -.09]));
    return animal;
  }

  var animals = [createElephant(), createDeer(), createRabbit()];
  animals[0].position.set(-4.7, -.05, .8); animals[0].scale.setScalar(.72);
  animals[1].position.set(3.8, -.05, .4); animals[1].scale.setScalar(.72);
  animals[2].position.set(2.1, -.03, 1.4); animals[2].scale.setScalar(.75);
  animals.forEach(function (animal) { world.add(animal); });

  var birds = [];
  var birdPositions = [[-3.35, 6.65, .65], [-1.15, 7.2, 1], [1.45, 7.15, .9], [3.45, 6.55, .65]];
  birdPositions.forEach(function (p, index) {
    var bird = createBird(index % 2 ? palette.ochre : palette.clay, .58 + index * .03);
    bird.position.set(p[0], p[1], p[2]);
    bird.rotation.y = index % 2 ? Math.PI : 0;
    world.add(bird);
    birds.push(bird);
  });

  var motes = new THREE.Group();
  for (var i = 0; i < 36; i += 1) {
    var mote = mesh(new THREE.CircleGeometry(.025 + Math.random() * .045, 8), new THREE.MeshBasicMaterial({ color: i % 3 ? 0xf5d58c : 0xffffff, transparent: true, opacity: .55 + Math.random() * .3 }), [(Math.random() - .5) * 16, Math.random() * 10, 1 + Math.random() * 2]);
    mote.userData.baseY = mote.position.y;
    mote.userData.speed = .25 + Math.random() * .55;
    motes.add(mote);
  }
  world.add(motes);

  function resize() {
    var width = loader.clientWidth || window.innerWidth;
    var height = loader.clientHeight || window.innerHeight;
    renderer.setSize(width, height, false);
    var aspect = width / Math.max(height, 1);
    var vertical = width < 640 ? 7.2 : 6.2;
    camera.top = vertical;
    camera.bottom = -vertical;
    camera.left = -vertical * aspect;
    camera.right = vertical * aspect;
    camera.updateProjectionMatrix();
  }
  resize();
  window.addEventListener('resize', resize, { passive: true });

  var clock = new THREE.Clock();
  function render() {
    if (stopped) return;
    var elapsed = clock.getElapsedTime();
    motes.children.forEach(function (mote, index) {
      mote.position.y = mote.userData.baseY + Math.sin(elapsed * mote.userData.speed + index) * .16;
      mote.position.x += Math.sin(elapsed * .2 + index) * .0008;
    });
    crowns.rotation.y = Math.sin(elapsed * .35) * .012;
    renderer.render(scene, camera);
    window.requestAnimationFrame(render);
  }
  render();

  function flap(bird, speed) {
    bird.userData.wings.forEach(function (wing) {
      gsap.to(wing.rotation, { x: wing.userData.side * 1.55, duration: speed || .16, repeat: -1, yoyo: true, ease: 'sine.inOut' });
    });
  }

  function flyBird(bird, delay, direction) {
    var sign = direction || 1;
    flap(bird, .12 + delay * .01);
    var tl = gsap.timeline({ delay: delay });
    tl.to(bird.position, { x: bird.position.x + sign * 2.2, y: bird.position.y + 1.15, z: 2.2, duration: .7, ease: 'power2.out' })
      .to(bird.position, { x: sign * 10.5, y: 10.4 - delay * .3, z: 3, duration: 1.35, ease: 'power1.in' });
    tl.to(bird.rotation, { z: sign * .12, duration: .6 }, 0);
    tl.to(bird.scale, { x: .18, y: .18, z: .18, duration: 1.3, ease: 'power1.in' }, .75);
  }

  tree.scale.set(.18, .08, .18);
  crowns.children.forEach(function (crown) { crown.scale.multiplyScalar(.02); });
  animals.forEach(function (animal) { animal.userData.finalScale = animal.scale.x; animal.scale.setScalar(.01); });
  birds.forEach(function (bird) { bird.userData.finalScale = bird.scale.x; bird.scale.setScalar(.01); });

  var timeline = gsap.timeline({
    defaults: { ease: 'power2.out' },
    onComplete: function () {
      stopped = true;
      renderer.dispose();
      window.removeEventListener('resize', resize);
      dismiss(false);
    }
  });

  function renderProgress() {
    var value = Math.round(progressState.value);
    progressBar.style.width = value + '%';
    progressNumber.textContent = value + '%';
  }

  // Chapter 1 — the tree grows slowly enough to be understood.
  timeline
    .to(canvas, { opacity: 1, duration: .45 }, 0)
    .to('.wl-sun', { opacity: 1, scale: 1.03, duration: 1.5 }, 0)
    .to('.wl-brand', { opacity: 1, y: 0, duration: .65 }, .15)
    .to('.wl-status', { opacity: 1, y: 0, duration: .65 }, .25)
    .to(tree.scale, { x: 1, y: 1, z: 1, duration: 2.1, ease: 'power2.out' }, .2)
    .to(progressState, { value: 34, duration: 2.15, ease: 'sine.inOut', onUpdate: renderProgress }, .15)
    .call(function () { message.textContent = 'Awakening the canopy'; }, null, 1.05);

  crowns.children.forEach(function (crown, index) {
    timeline.to(crown.scale, {
      x: crown.scale.x * 50,
      y: crown.scale.y * 50,
      z: crown.scale.z * 50,
      duration: .75,
      ease: 'back.out(1.45)'
    }, 1.15 + index * .08);
  });

  // Chapter 2 — animals gather below and birds settle on the branches.
  timeline
    .call(function () { message.textContent = 'Wildlife gathering beneath the tree'; }, null, 2.35)
    .to(progressState, { value: 64, duration: 1.45, ease: 'sine.inOut', onUpdate: renderProgress }, 2.2);

  animals.forEach(function (animal, index) {
    timeline.to(animal.scale, {
      x: animal.userData.finalScale,
      y: animal.userData.finalScale,
      z: animal.userData.finalScale,
      duration: .65,
      ease: 'back.out(1.8)'
    }, 2.45 + index * .18);
    timeline.to(animal.position, {
      y: animal.position.y + .08,
      duration: .5,
      repeat: 5,
      yoyo: true,
      ease: 'sine.inOut'
    }, 3.25 + index * .08);
  });

  birds.forEach(function (bird, index) {
    var restingRotation = bird.rotation.y;
    timeline.to(bird.scale, {
      x: bird.userData.finalScale,
      y: bird.userData.finalScale,
      z: bird.userData.finalScale,
      duration: .55,
      ease: 'back.out(1.8)'
    }, 2.85 + index * .15);
    timeline.to(bird.position, {
      y: bird.position.y + .07,
      duration: .6,
      repeat: 3,
      yoyo: true,
      ease: 'sine.inOut'
    }, 3.65 + index * .1);
    timeline.to(bird.rotation, {
      y: restingRotation + (index % 2 ? -.16 : .16),
      duration: .7,
      repeat: 2,
      yoyo: true,
      ease: 'sine.inOut'
    }, 3.8 + index * .12);
  });

  // Chapter 3 — hold the complete tableau so people can actually see it.
  timeline
    .call(function () { message.textContent = 'Birds resting on the branches'; }, null, 3.75)
    .call(function () { message.textContent = 'Animals sheltering beneath the canopy'; }, null, 4.65)
    .call(function () { message.textContent = 'The forest is ready to move'; }, null, 5.45)
    .to(progressState, { value: 78, duration: 2.1, ease: 'none', onUpdate: renderProgress }, 3.7)
    .to(world.rotation, { y: .022, duration: 2.05, ease: 'sine.inOut' }, 3.75)
    .to(crowns.scale, { x: 1.018, y: 1.012, z: 1.018, duration: .95, repeat: 1, yoyo: true, ease: 'sine.inOut' }, 3.82);

  // Chapter 4 — animals leave first. The birds remain perched a little longer.
  timeline.call(function () { message.textContent = 'The animals continue their journey'; }, null, 5.9);
  animals.forEach(function (animal, index) {
    var direction = index === 0 ? -1 : 1;
    timeline.to(animal.position, {
      x: animal.position.x + direction * (5.2 + index * .55),
      y: animal.position.y + .04,
      duration: 1.85,
      ease: 'power1.inOut'
    }, 6 + index * .12);
    timeline.to(animal.scale, {
      x: animal.userData.finalScale * .34,
      y: animal.userData.finalScale * .34,
      z: animal.userData.finalScale * .34,
      duration: 1.85,
      ease: 'power1.in'
    }, 6 + index * .12);
  });

  timeline
    .to(progressState, { value: 88, duration: 1.72, ease: 'sine.inOut', onUpdate: renderProgress }, 5.9)
    .call(function () {
      message.textContent = 'The birds take to the open sky';
      birds.forEach(function (bird, index) {
        flyBird(bird, index * .16, index < 2 ? -1 : 1);
      });
    }, null, 7.7)
    .to(progressState, { value: 100, duration: 1.65, ease: 'sine.inOut', onUpdate: renderProgress }, 7.7)
    .call(function () { message.textContent = 'Ready to explore consciously'; }, null, 9.15)
    .to(['.wl-brand', '.wl-status', '.wl-skip'], { opacity: 0, y: -8, duration: .45 }, 9.65)
    .to(canvas, { opacity: 0, duration: .52 }, 9.72)
    .to('.wl-sun', { opacity: 0, scale: 1.12, duration: .52 }, 9.72);

  // QA-only stage controls. They activate only when explicitly requested in
  // the URL and make the story's key frames easy to review.
  var previewStage = params.get('wildlife-stage');
  if (forcePreview && previewStage === 'tableau') timeline.pause(5.15);
  if (forcePreview && previewStage === 'departure') timeline.pause(7.35);

  window.setTimeout(function () {
    if (!loader.classList.contains('wl-complete')) dismiss(false);
  }, 16000);
  }
}());
