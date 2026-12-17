
//<![CDATA[
(function () {
  var OWNER = '16508020626823580260';
  var OWNER_NAME = 'ramazanbarut';

  function trn(t) { return String(t).toLowerCase().replace(/ı/g, 'i').replace(/İ/g, 'i').replace(/ş/g, 's').replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ö/g, 'o').replace(/ç/g, 'c').replace(/[^a-z0-9]/g, ''); }
  function htmlMetin(h) {
    var s = String(h || '').replace(/<br\s*\/?>/gi, '\n').replace(/<\/(p|div|li|h[1-6]|tr)>/gi, '\n').replace(/<[^>]+>/g, '');
    var t = document.createElement('textarea');
    t.innerHTML = s;
    return String(t.value).replace(/\u00a0/g, ' ');
  }

  /* ---- Sosyal / iletişim kodları: kod -> [ad, ikon, renk, adres başlangıcı] ---- */
  var SOS = {
    fb: ['Facebook', 'fab fa-facebook', '#1877f2', 'https://www.facebook.com/'],
    ig: ['Instagram', 'fab fa-instagram', '#c13584', 'https://www.instagram.com/'],
    yt: ['YouTube', 'fab fa-youtube', '#ff0000', 'https://www.youtube.com/@'],
    tt: ['TikTok', 'fab fa-tiktok', '#111111', 'https://www.tiktok.com/@'],
    x: ['X', 'fab fa-x-twitter', '#111111', 'https://x.com/'],
    tw: ['Twitter', 'fab fa-twitter', '#1d9bf0', 'https://twitter.com/'],
    twc: ['Twitch', 'fab fa-twitch', '#9146ff', 'https://www.twitch.tv/'],
    tg: ['Telegram', 'fab fa-telegram', '#229ed9', 'https://t.me/'],
    sc: ['Snapchat', 'fab fa-snapchat', '#e6b800', 'https://www.snapchat.com/add/'],
    th: ['Threads', 'fab fa-threads', '#111111', 'https://www.threads.net/@'],
    rd: ['Reddit', 'fab fa-reddit', '#ff4500', 'https://www.reddit.com/user/'],
    pt: ['Pinterest', 'fab fa-pinterest', '#e60023', 'https://www.pinterest.com/'],
    ln: ['LinkedIn', 'fab fa-linkedin', '#0a66c2', 'https://www.linkedin.com/in/'],
    kw: ['Kwai', 'fas fa-clapperboard', '#ff4906', 'https://www.kwai.com/@'],
    bs: ['Bluesky', 'fab fa-bluesky', '#1185fe', 'https://bsky.app/profile/'],
    msg: ['Messenger', 'fab fa-facebook-messenger', '#0084ff', 'https://m.me/'],
    vk: ['VK', 'fab fa-vk', '#0077ff', 'https://vk.com/'],
    thr: ['Threema', 'fas fa-comment-dots', '#2fb34a', 'https://threema.id/'],
    em: ['E-posta', 'fas fa-envelope', '#d44638', 'mailto:'],
    web: ['Web sitesi', 'fas fa-globe', '#0b5d1e', ''],
    /* eski kodlar çalışmaya devam eder */
    li: ['LinkedIn', 'fab fa-linkedin', '#0a66c2', 'https://www.linkedin.com/in/'],
    st: ['Steam', 'fab fa-steam', '#171a21', 'https://steamcommunity.com/id/'],
    gh: ['GitHub', 'fab fa-github', '#24292e', 'https://github.com/'],
    dc: ['Discord', 'fab fa-discord', '#5865f2', 'https://discord.gg/'],
    tr: ['Twitch', 'fab fa-twitch', '#9146ff', 'https://www.twitch.tv/'],
    pi: ['Pinterest', 'fab fa-pinterest', '#e60023', 'https://www.pinterest.com/']
  };
  /* ---- Bilgi kodları -> grup ---- */
  var DON = { dn: 1, bagis: 1, donate: 1 };
  function bagisUrl(v) { return (/^(https?:\/\/|mailto:|\/)/i.test(v)) ? v : 'https://' + v; }
  var INF = { cn: 'cn', cinsiyet: 'cn', c: 'cn', br: 'br', burc: 'br', tk: 'tk', takim: 'tk', t: 'tk', ms: 'ms', meslek: 'ms', r: 'ms', hb: 'hb', il: 'il', sp: 'sp' };

    var CN = {
      erkek: ['Erkek', 'fas fa-mars', '#8fd3ff'],
      e: ['Erkek', 'fas fa-mars', '#8fd3ff'],
      bay: ['Erkek', 'fas fa-mars', '#8fd3ff'],
      kadin: ['Kadın', 'fas fa-venus', '#ff9acb'],
      kiz: ['Kız', 'fas fa-venus', '#ff9acb'],
      k: ['Kadın', 'fas fa-venus', '#ff9acb'],
      bayan: ['Kadın', 'fas fa-venus', '#ff9acb'],
      diger: ['Diğer', 'fas fa-genderless', '#6a1b9a'],
      belirtilmemis: ['Belirtilmemiş', 'fas fa-genderless', '#607d8b']
    };
    var ZOD = {
      koc: ['Koç Burcu', '♈︎', '#d7263d'], boga: ['Boğa Burcu', '♉︎', '#2e7d32'], ikizler: ['İkizler Burcu', '♊︎', '#8a2be2'],
      yengec: ['Yengeç Burcu', '♋︎', '#1e88e5'], aslan: ['Aslan Burcu', '♌︎', '#e65100'], basak: ['Başak Burcu', '♍︎', '#6d4c41'],
      terazi: ['Terazi Burcu', '♎︎', '#00897b'], akrep: ['Akrep Burcu', '♏︎', '#b71c1c'], yay: ['Yay Burcu', '♐︎', '#f57c00'],
      oglak: ['Oğlak Burcu', '♑︎', '#455a64'], kova: ['Kova Burcu', '♒︎', '#0288d1'], balik: ['Balık Burcu', '♓︎', '#3949ab']
    };
    var TAK = {
      besiktas: ['Beşiktaş Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#111111 50%,#ffffff 50%)', 'https://upload.wikimedia.org/wikipedia/commons/d/da/BesiktasJK-Logo.svg'],
      galatasaray: ['Galatasaray Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#c8102e 50%,#fdb913 50%)', 'https://upload.wikimedia.org/wikipedia/commons/1/15/Galatasaray_SK.svg'],
      fenerbahce: ['Fenerbahçe Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#0a2a6b 50%,#ffd100 50%)', 'https://upload.wikimedia.org/wikipedia/commons/2/2f/Fenerbah%C3%A7e_100th_Anniversary_Crest.png'],
      trabzonspor: ['Trabzonspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#7b1e3a 50%,#1fa2e0 50%)'],
      bursaspor: ['Bursaspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#00843d 50%,#ffffff 50%)'],
      basaksehir: ['Başakşehir Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#f26a1b 50%,#17356e 50%)'],
      sivasspor: ['Sivasspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#ffffff 50%)'],
      kasimpasa: ['Kasımpaşa Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#17356e 50%,#ffffff 50%)'],
      konyaspor: ['Konyaspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#00843d 50%,#ffffff 50%)'],
      antalyaspor: ['Antalyaspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#ffffff 50%)'],
      goztepe: ['Göztepe Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#f9d71c 50%,#d2232a 50%)'],
      samsunspor: ['Samsunspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#ffffff 50%)'],
      rizespor: ['Rizespor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#00843d 50%,#1fa2e0 50%)'],
      alanyaspor: ['Alanyaspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#f58220 50%,#00843d 50%)'],
      kayserispor: ['Kayserispor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#f9d71c 50%)'],
      eyupspor: ['Eyüpspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#6a1b9a 50%,#f9d71c 50%)'],
      genclerbirligi: ['Gençlerbirliği Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#111111 50%)'],
      ankaragucu: ['Ankaragücü Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#f9d71c 50%,#17356e 50%)'],
      hatayspor: ['Hatayspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#8b1c1c 50%,#ffffff 50%)'],
      gaziantep: ['Gaziantep FK Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#111111 50%)'],
      kocaelispor: ['Kocaelispor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#00843d 50%,#111111 50%)'],
      mersin: ['Mersin İdmanyurdu Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#ffffff 50%)'],
      adanademirspor: ['Adana Demirspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#1fa2e0 50%,#17356e 50%)'],
      amedspor: ['Amedspor Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#d2232a 50%,#00843d 50%)'],
      barcelona: ['Barcelona Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#a50044 50%,#004d98 50%)'],
      realmadrid: ['Real Madrid Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#e8e8e8 50%,#1a3c8f 50%)'],
      manutd: ['Manchester United Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#da291c 50%,#111111 50%)'],
      liverpool: ['Liverpool Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#c8102e 50%,#f6eb61 50%)'],
      bayern: ['Bayern Münih Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#dc052d 50%,#0066b2 50%)'],
      juventus: ['Juventus Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#111111 50%,#ffffff 50%)'],
      arsenal: ['Arsenal Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#ef0107 50%,#ffffff 50%)'],
      chelsea: ['Chelsea Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#034694 50%,#ffffff 50%)'],
      mancity: ['Manchester City Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#6cabdd 50%,#1c2c5b 50%)'],
      psg: ['PSG Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#004170 50%,#da291c 50%)'],
      milan: ['Milan Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#fb090b 50%,#111111 50%)'],
      inter: ['Inter Taraftarı', 'fas fa-futbol', 'linear-gradient(135deg,#0068a8 50%,#111111 50%)']
    };
    var TAK_ALIAS = {
      bjk: 'besiktas', besiktasjk: 'besiktas', besiktas1903: 'besiktas', besikta: 'besiktas', kartal: 'besiktas',
      gs: 'galatasaray', gala: 'galatasaray', cimbom: 'galatasaray', galatasar: 'galatasaray', galatasary: 'galatasaray',
      fb: 'fenerbahce', fener: 'fenerbahce', fenerbahce1907: 'fenerbahce', fenerbahc: 'fenerbahce', fenerbahcefk: 'fenerbahce', kanarya: 'fenerbahce'
    };
    var ROZ = {
      filozof: ['Filozof', 'fas fa-scroll', '#5e35b1'], serbestmeslek: ['Serbest meslek', 'fas fa-screwdriver-wrench', '#00796b'], serbest: ['Serbest meslek', 'fas fa-screwdriver-wrench', '#00796b'], tadilat: ['Tadilatçı', 'fas fa-hammer', '#795548'], tamirat: ['Tamiratçı', 'fas fa-screwdriver-wrench', '#5d4037'], tamiratci: ['Tamiratçı', 'fas fa-screwdriver-wrench', '#5d4037'], tamirci: ['Tamirci', 'fas fa-wrench', '#5d4037'], tesisatci: ['Tesisatçı', 'fas fa-faucet-drip', '#0277bd'], elektrikci: ['Elektrikçi', 'fas fa-bolt', '#f9a825'], marangoz: ['Marangoz', 'fas fa-hammer', '#6d4c41'], boyaci: ['Boyacı', 'fas fa-paint-roller', '#ad1457'], berber: ['Berber', 'fas fa-scissors', '#37474f'], asci: ['Aşçı', 'fas fa-utensils', '#bf360c'], gamer: ['Oyuncu', 'fas fa-gamepad', '#11998e'],
      memur: ['Memur', 'fas fa-building-columns', '#37474f'], isci: ['İşçi', 'fas fa-helmet-safety', '#f57f17'], emekli: ['Emekli', 'fas fa-umbrella-beach', '#0097a7'],
      muhasebeci: ['Muhasebeci', 'fas fa-calculator', '#455a64'], satis: ['Satış / Ticaret', 'fas fa-cart-shopping', '#ef6c00'], editor: ['Editör', 'fas fa-pen-to-square', '#6d4c41'],
      cevirmen: ['Çevirmen', 'fas fa-language', '#1565c0'], seslendirmen: ['Seslendirmen', 'fas fa-microphone', '#ad1457'], podcast: ['Podcaster', 'fas fa-podcast', '#6a1b9a'],
      oyuncu: ['Gamer', 'fas fa-headset', '#11998e'], gamer: ['Gamer', 'fas fa-headset', '#11998e'], youtuber: ['Youtuber', 'fab fa-youtube', '#ff0000'], yayinci: ['Yayıncı', 'fas fa-video', '#9146ff'],
      yazar: ['Yazar', 'fas fa-pen-nib', '#800020'], dusunur: ['Düşünür', 'fas fa-brain', '#2c3e50'], muzisyen: ['Müzisyen', 'fas fa-guitar', '#6a1b9a'],
      ogretmen: ['Öğretmen', 'fas fa-chalkboard-user', '#2e7d32'], ogrenci: ['Öğrenci', 'fas fa-graduation-cap', '#1565c0'], doktor: ['Doktor', 'fas fa-user-doctor', '#c62828'],
      hemsire: ['Sağlık', 'fas fa-heart-pulse', '#d81b60'], muhendis: ['Mühendis', 'fas fa-gears', '#546e7a'], yazilimci: ['Yazılımcı', 'fas fa-code', '#37474f'],
      tasarimci: ['Tasarımcı', 'fas fa-palette', '#ad1457'], sanatci: ['Sanatçı', 'fas fa-paintbrush', '#e65100'], fotografci: ['Fotoğrafçı', 'fas fa-camera', '#455a64'],
      gazeteci: ['Gazeteci', 'fas fa-newspaper', '#4e342e'], avukat: ['Avukat', 'fas fa-scale-balanced', '#283593'], girisimci: ['Girişimci', 'fas fa-rocket', '#ef6c00'],
      sporcu: ['Sporcu', 'fas fa-futbol', '#2e7d32'], seyyah: ['Gezgin', 'fas fa-earth-europe', '#0277bd'], asci: ['Aşçı', 'fas fa-utensils', '#bf360c'],
      mimar: ['Mimar', 'fas fa-compass-drafting', '#5d4037'], akademisyen: ['Akademisyen', 'fas fa-book-open-reader', '#4527a0'], din: ['Din görevlisi', 'fas fa-mosque', '#00695c'],
      kitap: ['Kitapsever', 'fas fa-book', '#6d4c41'], film: ['Sinemasever', 'fas fa-film', '#212121'], muzik: ['Müzik', 'fas fa-music', '#7b1fa2'],
      teknoloji: ['Teknoloji', 'fas fa-microchip', '#0d47a1'], bilim: ['Bilim', 'fas fa-flask', '#00838f'], ciftci: ['Çiftçi', 'fas fa-seedling', '#558b2f'],
      esnaf: ['Esnaf', 'fas fa-store', '#8d6e63'], sofor: ['Şoför', 'fas fa-truck', '#37474f'], polis: ['Güvenlik', 'fas fa-shield-halved', '#1a237e'],
      /* s286 */ rapci: ['Rapçi', 'fas fa-microphone', '#212121'], sarkici: ['Şarkıcı', 'fas fa-microphone-lines', '#ad1457'], dj: ['DJ', 'fas fa-compact-disc', '#6a1b9a'],
      besteci: ['Besteci', 'fas fa-music', '#4527a0'], sozyazari: ['Söz yazarı', 'fas fa-file-pen', '#ad1457'], orkestra: ['Orkestra', 'fas fa-music', '#6a1b9a'],
      dansci: ['Dansçı', 'fas fa-shoe-prints', '#ad1457'], koreograf: ['Koreograf', 'fas fa-shoe-prints', '#c2185b'], aktor: ['Aktör', 'fas fa-masks-theater', '#ad1457'],
      aktris: ['Aktris', 'fas fa-masks-theater', '#ad1457'], komedyen: ['Komedyen', 'fas fa-face-laugh-beam', '#f9a825'], standup: ['Stand-up sanatçısı', 'fas fa-microphone-lines', '#ef6c00'],
      yonetmen: ['Yönetmen', 'fas fa-clapperboard', '#212121'], senarist: ['Senarist', 'fas fa-file-pen', '#37474f'], kameraman: ['Kameraman', 'fas fa-video', '#455a64'],
      ressam: ['Ressam', 'fas fa-paintbrush', '#e65100'], heykeltiras: ['Heykeltıraş', 'fas fa-monument', '#795548'], cizer: ['Çizer', 'fas fa-pencil', '#e65100'],
      karikaturist: ['Karikatürist', 'fas fa-pencil', '#f9a825'], programci: ['Programcı', 'fas fa-code', '#37474f'], kodlayici: ['Kodlayıcı', 'fas fa-terminal', '#37474f'],
      webgelistirici: ['Web geliştirici', 'fas fa-laptop-code', '#0288d1'], oyungelistirici: ['Oyun geliştirici', 'fas fa-cube', '#11998e'], veribilimci: ['Veri bilimci', 'fas fa-chart-pie', '#5e35b1'],
      sistem: ['Sistem yöneticisi', 'fas fa-server', '#455a64'], siber: ['Siber güvenlik', 'fas fa-user-shield', '#1a237e'], hacker: ['Hacker', 'fas fa-user-secret', '#212121'],
      blogger: ['Blog yazarı', 'fas fa-blog', '#800020'], icerik: ['İçerik üreticisi', 'fas fa-camera', '#c2185b'], fenomen: ['Fenomen', 'fas fa-star', '#f9a825'],
      moderator: ['Moderatör', 'fas fa-user-gear', '#455a64'], danisman: ['Danışman', 'fas fa-handshake', '#00796b'], yonetici: ['Yönetici', 'fas fa-briefcase', '#37474f'],
      bankaci: ['Bankacı', 'fas fa-building-columns', '#1565c0'], ekonomist: ['Ekonomist', 'fas fa-chart-line', '#2e7d32'], yatirimci: ['Yatırımcı', 'fas fa-chart-line', '#b8860b'],
      emlakci: ['Emlakçı', 'fas fa-house', '#455a64'], sigortaci: ['Sigortacı', 'fas fa-shield-halved', '#1565c0'], psikolog: ['Psikolog', 'fas fa-brain', '#6a1b9a'],
      psikiyatr: ['Psikiyatr', 'fas fa-brain', '#6a1b9a'], eczaci: ['Eczacı', 'fas fa-prescription-bottle-medical', '#2e7d32'], disci: ['Diş hekimi', 'fas fa-tooth', '#0288d1'],
      veteriner: ['Veteriner', 'fas fa-paw', '#8d6e63'], fizyoterapist: ['Fizyoterapist', 'fas fa-hand-holding-medical', '#d81b60'], diyetisyen: ['Diyetisyen', 'fas fa-apple-whole', '#2e7d32'],
      antrenor: ['Antrenör', 'fas fa-stopwatch', '#d84315'], futbolcu: ['Futbolcu', 'fas fa-futbol', '#2e7d32'], basketbolcu: ['Basketbolcu', 'fas fa-basketball', '#ef6c00'],
      hakem: ['Hakem', 'fas fa-flag', '#212121'], pilot: ['Pilot', 'fas fa-plane', '#0277bd'], kaptan: ['Kaptan', 'fas fa-anchor', '#01579b'],
      asker: ['Asker', 'fas fa-shield', '#455a64'], itfaiye: ['İtfaiyeci', 'fas fa-fire-extinguisher', '#c62828'], kuafor: ['Kuaför', 'fas fa-scissors', '#ad1457'],
      usta: ['Usta', 'fas fa-hammer', '#795548'], tesisat: ['Tesisatçı', 'fas fa-faucet', '#0288d1'], nakliye: ['Nakliyeci', 'fas fa-truck', '#37474f'],
      kurye: ['Kurye', 'fas fa-motorcycle', '#ef6c00'], garson: ['Garson', 'fas fa-bell-concierge', '#bf360c'], barista: ['Barista', 'fas fa-mug-hot', '#4e342e'],
      sef: ['Şef', 'fas fa-kitchen-set', '#bf360c'], tercuman: ['Tercüman', 'fas fa-language', '#1565c0'], spiker: ['Spiker', 'fas fa-microphone', '#455a64'],
      sunucu: ['Sunucu', 'fas fa-microphone', '#ad1457'], radyo: ['Radyocu', 'fas fa-radio', '#455a64'], imam: ['İmam', 'fas fa-mosque', '#00695c'],
      hoca: ['Hoca', 'fas fa-chalkboard-user', '#2e7d32'], evhanimi: ['Ev hanımı', 'fas fa-house', '#ad1457'], gonullu: ['Gönüllü', 'fas fa-hand-holding-heart', '#c62828'],
      aktivist: ['Aktivist', 'fas fa-bullhorn', '#c62828'], siyasetci: ['Siyasetçi', 'fas fa-landmark', '#37474f'], bilimadami: ['Bilim insanı', 'fas fa-flask', '#00838f'],
      arastirmaci: ['Araştırmacı', 'fas fa-magnifying-glass', '#4527a0'], tarihci: ['Tarihçi', 'fas fa-hourglass-half', '#795548'], sair: ['Şair', 'fas fa-feather-pointed', '#5d4037'],
      romanci: ['Romancı', 'fas fa-book', '#6d4c41'], koleksiyoncu: ['Koleksiyoncu', 'fas fa-box-archive', '#6d4c41'], rehber: ['Rehber', 'fas fa-map-location-dot', '#0277bd'],
      surucu: ['Sürücü', 'fas fa-car', '#455a64'], mucit: ['Mucit', 'fas fa-lightbulb', '#f9a825'], astronom: ['Astronom', 'fas fa-meteor', '#283593'],
      matematikci: ['Matematikçi', 'fas fa-square-root-variable', '#1565c0']
    };

    /* ---- Hobi ve ilgi alanları: anahtar -> [ad, ikon, renk] ---- */
    var KONU = {
      kitap: ['Kitap okumak', 'fas fa-book-open', '#6d4c41'], okuma: ['Okumak', 'fas fa-glasses', '#6d4c41'],
      yazmak: ['Yazı yazmak', 'fas fa-file-pen', '#800020'], yazarlik: ['Yazarlık', 'fas fa-pen-nib', '#800020'], yazi: ['Yazı yazmak', 'fas fa-file-pen', '#800020'],
      siir: ['Şiir', 'fas fa-feather-pointed', '#5d4037'], edebiyat: ['Edebiyat', 'fas fa-book-bookmark', '#5d4037'],
      sinema: ['Sinema', 'fas fa-clapperboard', '#212121'], film: ['Film izlemek', 'fas fa-film', '#212121'], dizi: ['Dizi', 'fas fa-tv', '#37474f'],
      tiyatro: ['Tiyatro', 'fas fa-masks-theater', '#ad1457'], belgesel: ['Belgesel', 'fas fa-camera-retro', '#455a64'], anime: ['Anime', 'fas fa-torii-gate', '#c2185b'],
      muzik: ['Müzik', 'fas fa-music', '#7b1fa2'], gitar: ['Gitar', 'fas fa-guitar', '#8d4004'], piyano: ['Piyano', 'fas fa-keyboard', '#4527a0'], saz: ['Saz / Bağlama', 'fas fa-guitar', '#6d4c41'], sarki: ['Şarkı', 'fas fa-microphone-lines', '#ad1457'], podcast: ['Podcast', 'fas fa-podcast', '#6a1b9a'],
      oyun: ['Oyun', 'fas fa-gamepad', '#11998e'], bilgisayaroyun: ['Bilgisayar oyunları', 'fas fa-desktop', '#11998e'], satranc: ['Satranç', 'fas fa-chess', '#3e2723'], bulmaca: ['Bulmaca', 'fas fa-puzzle-piece', '#e65100'], zeka: ['Zeka oyunları', 'fas fa-brain', '#e65100'],
      futbol: ['Futbol', 'fas fa-futbol', '#2e7d32'], football: ['Futbol', 'fas fa-futbol', '#2e7d32'], soccer: ['Futbol', 'fas fa-futbol', '#2e7d32'],
      basket: ['Basketbol', 'fas fa-basketball', '#ef6c00'], basketbol: ['Basketbol', 'fas fa-basketball', '#ef6c00'], basketball: ['Basketbol', 'fas fa-basketball', '#ef6c00'],
      voley: ['Voleybol', 'fas fa-volleyball', '#f9a825'], voleybol: ['Voleybol', 'fas fa-volleyball', '#f9a825'], volleyball: ['Voleybol', 'fas fa-volleyball', '#f9a825'],
      tenis: ['Tenis', 'fas fa-table-tennis-paddle-ball', '#558b2f'], tennis: ['Tenis', 'fas fa-table-tennis-paddle-ball', '#558b2f'], masatenisi: ['Masa tenisi', 'fas fa-table-tennis-paddle-ball', '#c62828'], tabletennis: ['Masa tenisi', 'fas fa-table-tennis-paddle-ball', '#c62828'], pingpong: ['Masa tenisi', 'fas fa-table-tennis-paddle-ball', '#c62828'],
      yuzme: ['Yüzme', 'fas fa-person-swimming', '#0288d1'], swimming: ['Yüzme', 'fas fa-person-swimming', '#0288d1'], kosu: ['Koşu', 'fas fa-person-running', '#d84315'], running: ['Koşu', 'fas fa-person-running', '#d84315'], bisiklet: ['Bisiklet', 'fas fa-bicycle', '#00897b'], cycling: ['Bisiklet', 'fas fa-bicycle', '#00897b'], yuruyus: ['Doğa yürüyüşü', 'fas fa-person-hiking', '#558b2f'], hiking: ['Doğa yürüyüşü', 'fas fa-person-hiking', '#558b2f'], fitness: ['Fitness', 'fas fa-dumbbell', '#455a64'], spor: ['Spor', 'fas fa-medal', '#2e7d32'], yoga: ['Yoga', 'fas fa-spa', '#8e24aa'], meditasyon: ['Meditasyon', 'fas fa-yin-yang', '#8e24aa'],
      kamp: ['Kamp', 'fas fa-campground', '#33691e'], doga: ['Doğa', 'fas fa-tree', '#2e7d32'], dag: ['Dağcılık', 'fas fa-mountain-sun', '#5d4037'], balik: ['Balık tutmak', 'fas fa-fish', '#0277bd'], bahce: ['Bahçecilik', 'fas fa-seedling', '#558b2f'], cicek: ['Çiçek / Bitki', 'fas fa-leaf', '#558b2f'], hayvan: ['Hayvanlar', 'fas fa-paw', '#8d6e63'], kedi: ['Kediler', 'fas fa-cat', '#8d6e63'], kopek: ['Köpekler', 'fas fa-dog', '#8d6e63'],
      fotograf: ['Fotoğrafçılık', 'fas fa-camera', '#455a64'], resim: ['Resim', 'fas fa-palette', '#e65100'], cizim: ['Çizim', 'fas fa-pencil', '#e65100'], tasarim: ['Tasarım', 'fas fa-pen-ruler', '#ad1457'], video: ['Video üretimi', 'fas fa-video', '#c62828'], elisi: ['El işleri', 'fas fa-scissors', '#ad1457'], koleksiyon: ['Koleksiyon', 'fas fa-box-archive', '#6d4c41'],
      yemek: ['Yemek yapmak', 'fas fa-utensils', '#bf360c'], mutfak: ['Mutfak', 'fas fa-utensils', '#bf360c'], kahve: ['Kahve', 'fas fa-mug-hot', '#4e342e'], cay: ['Çay', 'fas fa-mug-saucer', '#8d1c1c'],
      seyahat: ['Seyahat', 'fas fa-earth-europe', '#0277bd'], gezi: ['Gezi', 'fas fa-map-location-dot', '#0277bd'], kesif: ['Keşif', 'fas fa-compass', '#00695c'], araba: ['Arabalar', 'fas fa-car', '#455a64'], motor: ['Motosiklet', 'fas fa-motorcycle', '#37474f'],
      teknoloji: ['Teknoloji', 'fas fa-microchip', '#0d47a1'], yazilim: ['Yazılım', 'fas fa-code', '#37474f'], kodyazmak: ['Kodlama', 'fas fa-code', '#37474f'], kodlama: ['Kodlama', 'fas fa-terminal', '#37474f'], programlama: ['Programlama', 'fas fa-code', '#37474f'], bilgisayar: ['Bilgisayar', 'fas fa-laptop-code', '#37474f'], yapayzeka: ['Yapay zekâ', 'fas fa-robot', '#5e35b1'], siber: ['Siber güvenlik', 'fas fa-user-shield', '#1a237e'], mobil: ['Mobil', 'fas fa-mobile-screen', '#00838f'],
      bilim: ['Bilim', 'fas fa-flask', '#00838f'], uzay: ['Uzay', 'fas fa-rocket', '#283593'], astronomi: ['Astronomi', 'fas fa-meteor', '#283593'], fizik: ['Fizik', 'fas fa-atom', '#00838f'], matematik: ['Matematik', 'fas fa-square-root-variable', '#1565c0'],
      tarih: ['Tarih', 'fas fa-hourglass-half', '#795548'], felsefe: ['Felsefe', 'fas fa-brain', '#2c3e50'], psikoloji: ['Psikoloji', 'fas fa-brain', '#6a1b9a'], sosyoloji: ['Sosyoloji', 'fas fa-people-group', '#455a64'], din: ['Din / İnanç', 'fas fa-mosque', '#00695c'], dil: ['Dil öğrenmek', 'fas fa-language', '#1565c0'],
      ekonomi: ['Ekonomi', 'fas fa-chart-line', '#2e7d32'], finans: ['Finans', 'fas fa-coins', '#b8860b'], borsa: ['Borsa', 'fas fa-chart-line', '#2e7d32'], girisim: ['Girişimcilik', 'fas fa-rocket', '#ef6c00'], siyaset: ['Siyaset', 'fas fa-landmark', '#37474f'], hukuk: ['Hukuk', 'fas fa-scale-balanced', '#283593'], gundem: ['Gündem', 'fas fa-newspaper', '#4e342e'],
      egitim: ['Eğitim', 'fas fa-graduation-cap', '#1565c0'], saglik: ['Sağlık', 'fas fa-heart-pulse', '#d81b60'], gonullu: ['Gönüllülük', 'fas fa-hand-holding-heart', '#c62828'], cevre: ['Çevre', 'fas fa-leaf', '#2e7d32'], sosyalmedya: ['Sosyal medya', 'fas fa-hashtag', '#1877f2'], blog: ['Blog yazarlığı', 'fas fa-blog', '#800020'],
      /* s286 */ dans: ['Dans', 'fas fa-shoe-prints', '#ad1457'], halay: ['Halay / Halk oyunları', 'fas fa-people-group', '#c62828'], bale: ['Bale', 'fas fa-shoe-prints', '#ec407a'],
      notalmak: ['Not almak', 'fas fa-note-sticky', '#f9a825'], gunluk: ['Günlük tutmak', 'fas fa-feather', '#6d4c41'], dinleme: ['Müzik dinlemek', 'fas fa-headphones', '#7b1fa2'],
      hoparlor: ['Ses sistemleri', 'fas fa-volume-high', '#455a64'], dj: ['DJ', 'fas fa-compact-disc', '#6a1b9a'], deejay: ['DJ', 'fas fa-compact-disc', '#6a1b9a'],
      rap: ['Rap', 'fas fa-microphone', '#212121'], hiphop: ['Hip-hop', 'fas fa-microphone', '#212121'], rock: ['Rock', 'fas fa-guitar', '#b71c1c'],
      metal: ['Metal', 'fas fa-guitar', '#212121'], klasikmuzik: ['Klasik müzik', 'fas fa-music', '#4527a0'], caz: ['Caz', 'fas fa-music', '#0d47a1'],
      opera: ['Opera', 'fas fa-masks-theater', '#880e4f'], koro: ['Koro', 'fas fa-people-group', '#7b1fa2'], davul: ['Davul', 'fas fa-drum', '#8d4004'],
      keman: ['Keman', 'fas fa-music', '#6d4c41'], besteci: ['Beste yapmak', 'fas fa-music', '#4527a0'], sozyazarligi: ['Söz yazarlığı', 'fas fa-file-pen', '#ad1457'],
      konsol: ['Konsol oyunları', 'fas fa-gamepad', '#1565c0'], mobiloyun: ['Mobil oyunlar', 'fas fa-mobile-screen-button', '#11998e'], esport: ['E-spor', 'fas fa-trophy', '#f9a825'],
      rpg: ['Rol yapma oyunları', 'fas fa-dice-d20', '#6a1b9a'], tavla: ['Tavla', 'fas fa-dice', '#5d4037'], okey: ['Okey', 'fas fa-dice-d6', '#c62828'],
      iskambil: ['Kart oyunları', 'fas fa-diamond', '#c62828'], poker: ['Poker', 'fas fa-diamond', '#212121'], lego: ['Lego / Yapı oyunları', 'fas fa-cubes', '#f9a825'],
      bilardo: ['Bilardo', 'fas fa-circle-dot', '#2e7d32'], bowling: ['Bowling', 'fas fa-bowling-ball', '#455a64'], dart: ['Dart', 'fas fa-bullseye', '#c62828'],
      boks: ['Boks', 'fas fa-hand-fist', '#c62828'], gures: ['Güreş', 'fas fa-hand-fist', '#8d6e63'], karate: ['Dövüş sanatları', 'fas fa-user-ninja', '#212121'],
      okculuk: ['Okçuluk', 'fas fa-crosshairs', '#5d4037'], golf: ['Golf', 'fas fa-golf-ball-tee', '#2e7d32'], kayak: ['Kayak', 'fas fa-person-skiing', '#0288d1'],
      snowboard: ['Snowboard', 'fas fa-person-snowboarding', '#0288d1'], paten: ['Paten', 'fas fa-person-skating', '#00897b'], yelken: ['Yelken', 'fas fa-sailboat', '#0277bd'],
      surf: ['Sörf', 'fas fa-water', '#0288d1'], dalis: ['Dalış', 'fas fa-water', '#01579b'], tirmanis: ['Tırmanış', 'fas fa-mountain', '#5d4037'],
      atletizm: ['Atletizm', 'fas fa-stopwatch', '#d84315'], beyzbol: ['Beyzbol', 'fas fa-baseball', '#c62828'], ragbi: ['Ragbi', 'fas fa-football', '#6d4c41'],
      binicilik: ['Binicilik', 'fas fa-horse', '#6d4c41'], kusgozlemi: ['Kuş gözlemi', 'fas fa-dove', '#558b2f'], alisveris: ['Alışveriş', 'fas fa-bag-shopping', '#ad1457'],
      moda: ['Moda', 'fas fa-shirt', '#ad1457'], makyaj: ['Makyaj / Güzellik', 'fas fa-wand-magic-sparkles', '#d81b60'], orgu: ['Örgü / Dikiş', 'fas fa-socks', '#ad1457'],
      ahsap: ['Ahşap işleri', 'fas fa-hammer', '#795548'], tamir: ['Tamir / Tadilat', 'fas fa-wrench', '#546e7a'], elektronik: ['Elektronik', 'fas fa-bolt', '#f9a825'],
      robotik: ['Robotik', 'fas fa-robot', '#5e35b1'], '3d': ['3D tasarım', 'fas fa-cube', '#0288d1'], drone: ['Drone', 'fas fa-plane', '#37474f'],
      modelcilik: ['Modelcilik', 'fas fa-plane', '#455a64'], pul: ['Pul koleksiyonu', 'fas fa-stamp', '#6d4c41'], numismatik: ['Para koleksiyonu', 'fas fa-coins', '#b8860b'],
      antika: ['Antika', 'fas fa-gem', '#8d6e63'], astroloji: ['Astroloji', 'fas fa-moon', '#5e35b1'], tarot: ['Tarot / Fal', 'fas fa-moon', '#4527a0'],
      gizem: ['Gizem', 'fas fa-user-secret', '#37474f'], polisiye: ['Polisiye', 'fas fa-magnifying-glass', '#37474f'], komplo: ['Komplo teorileri', 'fas fa-eye', '#455a64'],
      mitoloji: ['Mitoloji', 'fas fa-dragon', '#8d6e63'], fantastik: ['Fantastik', 'fas fa-dragon', '#6a1b9a'], bilimkurgu: ['Bilim kurgu', 'fas fa-user-astronaut', '#283593'],
      mizah: ['Mizah', 'fas fa-face-laugh-beam', '#f9a825'], standup: ['Stand-up', 'fas fa-microphone-lines', '#ef6c00'], sohbet: ['Sohbet', 'fas fa-comments', '#1565c0'],
      tartisma: ['Tartışma', 'fas fa-comments', '#c62828'], sarap: ['Şarap', 'fas fa-wine-glass', '#880e4f'], pasta: ['Pasta / Tatlı', 'fas fa-cake-candles', '#d81b60'],
      tatli: ['Tatlı', 'fas fa-ice-cream', '#ec407a'], pizza: ['Pizza', 'fas fa-pizza-slice', '#ef6c00'], burger: ['Fast food', 'fas fa-burger', '#ef6c00'],
      mangal: ['Mangal / Barbekü', 'fas fa-fire', '#bf360c'], beslenme: ['Sağlıklı beslenme', 'fas fa-apple-whole', '#2e7d32'], dua: ['Dua / İbadet', 'fas fa-hands-praying', '#00695c'],
      kuran: ['Kur\'an', 'fas fa-book-quran', '#00695c'], tasavvuf: ['Tasavvuf', 'fas fa-star-and-crescent', '#00695c'], arkeoloji: ['Arkeoloji', 'fas fa-monument', '#795548'],
      cografya: ['Coğrafya', 'fas fa-globe', '#0277bd'], harita: ['Haritalar', 'fas fa-map', '#0277bd'], havacilik: ['Havacılık', 'fas fa-plane', '#0277bd'],
      denizcilik: ['Denizcilik', 'fas fa-anchor', '#01579b'], tren: ['Trenler', 'fas fa-train', '#455a64'], karavan: ['Karavan', 'fas fa-caravan', '#33691e'],
      piknik: ['Piknik', 'fas fa-utensils', '#558b2f'], webtasarim: ['Web tasarımı', 'fas fa-globe', '#0288d1'], android: ['Android', 'fab fa-android', '#3ddc84'],
      apple: ['Apple', 'fab fa-apple', '#212121'], linux: ['Linux', 'fab fa-linux', '#212121'], windows: ['Windows', 'fab fa-windows', '#0078d4'],
      python: ['Python', 'fab fa-python', '#3776ab'], javascript: ['JavaScript', 'fab fa-js', '#f7df1e'], veritabani: ['Veri tabanı', 'fas fa-database', '#455a64'],
      sunucu: ['Sunucu', 'fas fa-server', '#455a64'], kripto: ['Kripto para', 'fab fa-bitcoin', '#f7931a'], bitcoin: ['Bitcoin', 'fab fa-bitcoin', '#f7931a'],
      wordpress: ['WordPress', 'fab fa-wordpress', '#21759b'], seo: ['SEO', 'fas fa-magnifying-glass-chart', '#2e7d32'], pazarlama: ['Pazarlama', 'fas fa-bullhorn', '#ef6c00'],
      reklam: ['Reklam', 'fas fa-bullhorn', '#c62828'], emlak: ['Emlak', 'fas fa-house', '#455a64'], yatirim: ['Yatırım', 'fas fa-chart-line', '#2e7d32'],
      programci: ['Programcılık', 'fas fa-code', '#37474f'], oyungelistirme: ['Oyun geliştirme', 'fas fa-cube', '#11998e'], kimya: ['Kimya', 'fas fa-flask-vial', '#00838f'],
      biyoloji: ['Biyoloji', 'fas fa-dna', '#2e7d32'], tip: ['Tıp', 'fas fa-stethoscope', '#c62828'], jeoloji: ['Jeoloji', 'fas fa-mountain', '#795548'],
      hava: ['Meteoroloji', 'fas fa-cloud-sun', '#0288d1'], mimari: ['Mimari', 'fas fa-compass-drafting', '#5d4037'], icmimar: ['İç mekan', 'fas fa-couch', '#8d6e63'],
      ingilizce: ['İngilizce', 'fas fa-language', '#1565c0'], almanca: ['Almanca', 'fas fa-language', '#1565c0'], arapca: ['Arapça', 'fas fa-language', '#00695c'],
      japonca: ['Japonca', 'fas fa-language', '#c62828'], korece: ['Korece', 'fas fa-language', '#c2185b'], ispanyolca: ['İspanyolca', 'fas fa-language', '#ef6c00'],
      fransizca: ['Fransızca', 'fas fa-language', '#1a237e'], rusca: ['Rusça', 'fas fa-language', '#455a64']
    };
    var HOB = { ad: 'Hobi', ic: 'fas fa-star', bg: '#00897b' };
    var ILG = { ad: 'İlgi alanı', ic: 'fas fa-lightbulb', bg: '#6a1b9a' };
    var PARTI = {
      akparti: ['AK Parti', 'fas fa-landmark', '#f58220'], akp: ['AK Parti', 'fas fa-landmark', '#f58220'],
      chp: ['CHP', 'fas fa-landmark', '#d32f2f'], mhp: ['MHP', 'fas fa-landmark', '#b71c1c'],
      iyiparti: ['İYİ Parti', 'fas fa-landmark', '#00a3e0'], iyi: ['İYİ Parti', 'fas fa-landmark', '#00a3e0'],
      demparti: ['DEM Parti', 'fas fa-landmark', '#2e7d32'], dem: ['DEM Parti', 'fas fa-landmark', '#2e7d32'],
      yenidenrefah: ['Yeniden Refah Partisi', 'fas fa-landmark', '#c62828'], zafer: ['Zafer Partisi', 'fas fa-landmark', '#1a237e'],
      saadet: ['Saadet Partisi', 'fas fa-landmark', '#e91e63'],
      bagimsiz: ['Bağımsız', 'fas fa-user', '#546e7a'], partisiz: ['Partisiz', 'fas fa-user', '#546e7a']
    };
    /* Hakkımda kodları rehberi (üye balonu) bu tabloları okur */
    window.rbKodlar = { SOS: SOS, CN: CN, ZOD: ZOD, TAK: TAK, ROZ: ROZ, KONU: KONU, PARTI: PARTI };
    function ara(tablo, key) {
      if (tablo[key]) return tablo[key];
      var en = '', bul = null;
      for (var k in tablo) { if (k.length >= 3 && key.indexOf(k) > -1 && k.length > en.length) { en = k; bul = tablo[k]; } }
      return bul;
    }
    function basla(tablo, key) {
      if (tablo[key]) return tablo[key];
      for (var k in tablo) { if (key.indexOf(k) === 0) return tablo[k]; }
      return null;
    }
    function mesafe(a, b) {
      var once = [], simdi = [], i, j;
      for (j = 0; j <= b.length; j++) once[j] = j;
      for (i = 1; i <= a.length; i++) {
        simdi = [i];
        for (j = 1; j <= b.length; j++) simdi[j] = Math.min(simdi[j - 1] + 1, once[j] + 1, once[j - 1] + (a.charAt(i - 1) === b.charAt(j - 1) ? 0 : 1));
        once = simdi;
      }
      return once[b.length];
    }
    function takBul(key) {
      if (TAK[key]) return TAK[key];
      if (TAK_ALIAS[key]) return TAK[TAK_ALIAS[key]];
      var aliases = Object.keys(TAK_ALIAS), best = '', bestDist = 99;
      for (var i = 0; i < aliases.length; i++) {
        var d = mesafe(key, aliases[i]);
        if (d < bestDist) { bestDist = d; best = aliases[i]; }
      }
      var limit = key.length >= 7 ? 2 : (key.length >= 4 ? 1 : 0);
      if (best && bestDist <= limit) return TAK[TAK_ALIAS[best]];
      return basla(TAK, key);
    }
    function adres(d, c, v) {
      if (c === 'em') return /^mailto:/i.test(v) ? v : 'mailto:' + v;
      if (/^https?:\/\//i.test(v)) return v;
      if (!d[3]) return 'https://' + v.replace(/^\/+/, '');
      if (/^[\w.-]+\.[a-z]{2,}\//i.test(v)) return 'https://' + v;
      return d[3] + v.replace(/^@/, '');
    }

    function parse(text) {
      var out = { bagis: '', links: [], rozet: { br: [], tk: [], ms: [], hb: [], il: [], sp: [] }, cinsiyet: null, metin: '', var_: false, kayit: '', ulke: '' };
      var seen = {}, keep = [];
      /* s295: görünmez karakterler boşluğa çevrilir; bağış kodu (dn#, bagis#, donate#) bağlantıya bitişik yazılınca da,
         önceki koda yapışık olsa bile okunur ve metinden ayrılır */
      text = String(text || '').replace(/[\u200b-\u200d\u2060\ufeff]/g, ' ');
      /* kodlar virgülle ya da bitişik yazılmışsa ("ms#Yazar,hb#Oyun ky#2026fb#RBarut33") araya boşluk konur */
      text = text.replace(/([^\s])((?:cn|br|tk|ms|hb|il|sp|ulk|ul|ky|dn|bagis|donate|fb|ig|yt|tt|twc|tw|tg|sc|th|rd|pt|ln|kw|bs|msg|vk|thr|em|web|li|st|gh|dc|tr|pi|x)#)/ig, function (all, pr, kod) { return pr + ' ' + kod; });
      var bagisYakala = function (all, lead, kod, val) {
        val = String(val || '').replace(/[)\]}>.,;:!?'"]+$/, '');
        if (!val) return all;
        out.bagis = bagisUrl(val); out.var_ = true;
        return lead + ' ';
      };
      text = text.replace(/(^|[^A-Za-z0-9])(dn|bagis|bağış|donate)#\s*((?:https?:\/\/|www\.)[^\s<>"']+)/ig, bagisYakala);
      text = text.replace(/()(dn|bagis|donate)#((?:https?:\/\/|www\.)[^\s<>"']+)/ig, bagisYakala);
      text = text.replace(/(^|\s)(dn|bagis|donate)#\s*([^\s,;<>"']+)/ig, bagisYakala);
      function ekle(c, v) {
        v = String(v || '').trim();
        if (!v) return;
        var d = SOS[c];
        if (d) {
          var u = adres(d, c, v), key = c + '|' + u.toLowerCase();
          if (seen[key]) return;
          seen[key] = 1;
          var disp = /^https?:/i.test(v) ? '' : v.replace(/^@/, '');
          out.links.push({ ad: disp ? d[0] + ': ' + disp : d[0], ic: d[1], cl: d[2], url: u });
          out.var_ = true;
          return;
        }
        var g = INF[c], k = trn(v), it = null;
        if (g === 'cn') {
          var cn = CN[k];
          it = cn ? { ad: cn[0], ic: cn[1], bg: cn[2] } : null; /* tanınmayan değer için simge gösterilmez */
        } else if (g === 'br') {
          var z = ZOD[k.replace(/burcu?$/, '')];
          it = z ? { ad: z[0], ic: z[1], bg: z[2], zod: true } : { ad: v + ' Burcu', ic: 'fas fa-star', bg: '#5e35b1' };
        } else if (g === 'tk') {
          var t = takBul(k);
          it = t ? { ad: t[0].replace(/\s+Taraftarı$/i, ''), ic: t[1], bg: t[2], logo: t[3] || '' } : { ad: v, ic: 'fas fa-futbol', bg: 'linear-gradient(135deg,#455a64 50%,#cfd8dc 50%)' };
        } else if (g === 'ms') {
          var r = ROZ[k] || basla(ROZ, k);
          it = r ? { ad: r[0], ic: r[1], bg: r[2] } : { ad: v, ic: 'fas fa-briefcase', bg: '#00796b' };
        } else if (g === 'hb' || g === 'il') {
          var f = ara(KONU, k), base = g === 'hb' ? HOB : ILG;
          it = f ? { ad: base.ad + ': ' + f[0], ic: f[1], bg: f[2] } : { ad: base.ad + ': ' + v, ic: base.ic, bg: base.bg };
        } else if (g === 'sp') {
          var p = ara(PARTI, k);
          it = p ? { ad: 'Siyasi parti: ' + p[0], ic: p[1], bg: p[2] } : { ad: 'Siyasi parti: ' + v, ic: 'fas fa-flag', bg: '#37474f' };
        }
        if (!it) return;
        if (g === 'cn') { out.cinsiyet = it; out.var_ = true; return; }
        var key2 = g + '|' + it.ad;
        if (seen[key2]) return;
        seen[key2] = 1;
        out.rozet[g].push(it);
        out.var_ = true;
      }
      function kayitTarihi(v) {
        v = String(v || '').trim().replace(/[\/\-]/g, '.');
        if (/^(19|20)\d{2}$/.test(v)) return v;
        var a = v.split('.');
        if (a.length !== 3) return '';
        var x = parseInt(a[0], 10), y = parseInt(a[1], 10), z = parseInt(a[2], 10), gun, ay, yil;
        if (String(a[0]).length === 4) { yil=x; ay=y; gun=z; }
        else { yil=z; if (x > 12) { gun=x; ay=y; } else if (y > 12) { gun=y; ay=x; } else { gun=x; ay=y; } }
        if (!/^(19|20)\d{2}$/.test(String(yil)) || ay < 1 || ay > 12 || gun < 1 || gun > 31) return '';
        return ('0' + gun).slice(-2) + '.' + ('0' + ay).slice(-2) + '.' + yil;
      }
      String(text || '').split(/\n/).forEach(function (line) {
        line = line.replace(/(^|\s)(?:ul|ulk)#([A-Za-z]{2})(?=\s|$)/ig, function (all, lead, code) {
          out.ulke = code.toLowerCase(); out.var_ = true; return lead;
        });
        line = line.replace(/(^|\s)ky#((?:19|20)\d{2}|\d{1,4}[.\/\-]\d{1,2}[.\/\-]\d{1,4})(?=\s|$)/ig, function (all, lead, value) {
          var normalized = kayitTarihi(value); if (normalized) { out.kayit = normalized; out.var_ = true; }
          return lead;
        });
        var re = /(^|\s)([A-Za-z]{1,6}(?:,[A-Za-z]{1,6})*)#/g, m, markers = [];
        while ((m = re.exec(line))) {
          var cs = m[2].toLowerCase().split(',');
          var ok = cs.every(function (c) { return SOS[c] || INF[c] || DON[c]; });
          markers.push({ s: m.index + m[1].length, e: re.lastIndex, codes: cs, valid: ok });
        }
        if (!markers.length) { keep.push(line); return; }
        var plain = [], prefix = line.slice(0, markers[0].s);
        if (prefix) plain.push(prefix);
        markers.forEach(function (h, i) {
          var vEnd = (i + 1 < markers.length) ? markers[i + 1].s : line.length;
          var segment = line.slice(h.e, vEnd);
          if (!h.valid) { plain.push(line.slice(h.s, vEnd)); return; }
          var social = h.codes.filter(function (c) { return !!SOS[c]; });
          var info = h.codes.filter(function (c) { return !!INF[c]; });
          if (social.length) {
            var lead = segment.search(/\S/);
            var tail = lead < 0 ? '' : segment.slice(lead);
            var token = tail ? ((tail.match(/^[^\s,;]+/) || [])[0] || '') : '';
            if (!token) { plain.push(line.slice(h.s, vEnd)); return; }
            social.forEach(function (c) { ekle(c, token); });
            var rest = segment.slice(lead + token.length);
            if (rest.trim()) plain.push(rest);
          }
          var don = h.codes.filter(function (c) { return !!DON[c]; });
          if (don.length) {
            var l2 = segment.search(/\S/), t2 = l2 < 0 ? '' : segment.slice(l2), tk2 = t2 ? ((t2.match(/^[^\s,;]+/) || [])[0] || '') : '';
            if (!tk2) { plain.push(line.slice(h.s, vEnd)); return; }
            out.bagis = bagisUrl(tk2); out.var_ = true;
            var r2 = segment.slice(l2 + tk2.length);
            if (r2.trim()) plain.push(r2);
          }
          if (info.length) {
            var vals = segment.split(/\s*[,;]\s*/).map(function (x) { return x.trim(); }).filter(Boolean);
            if (!vals.length) { plain.push(line.slice(h.s, vEnd)); return; }
            info.forEach(function (c) {
              var secilen = INF[c] === 'br' ? vals.slice(0, 1) : vals;
              secilen.forEach(function (v) { ekle(c, v); });
            });
          }
        });
        if (plain.length) keep.push(plain.join(''));
      });
      out.metin = keep.join('\n').replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
      return out;
    }

    var RB_YZ_BASLIK = { br: 'Burç', tk: 'Takım', ms: 'Meslek', hb: 'Hobi', il: 'İlgi alanı', sp: 'Siyasi görüş' };
    /* Vikipedi bağlantıları: "Galatasaray Taraftarı" gibi görünen adlar Vikipedi'de yok; resmî madde adıyla aranır.
       "go=Go" ile madde adı tam tutarsa doğrudan maddeye, tutmazsa en yakın sonuçlara gidilir. */
    var RB_WIKI = {
      'Beşiktaş Taraftarı': 'Beşiktaş JK', 'Galatasaray Taraftarı': 'Galatasaray SK', 'Fenerbahçe Taraftarı': 'Fenerbahçe SK',
      'Trabzonspor Taraftarı': 'Trabzonspor', 'Bursaspor Taraftarı': 'Bursaspor', 'Başakşehir Taraftarı': 'İstanbul Başakşehir FK',
      'Sivasspor Taraftarı': 'Sivasspor', 'Kasımpaşa Taraftarı': 'Kasımpaşa SK', 'Konyaspor Taraftarı': 'Konyaspor',
      'Antalyaspor Taraftarı': 'Antalyaspor', 'Göztepe Taraftarı': 'Göztepe SK', 'Samsunspor Taraftarı': 'Samsunspor',
      'Rizespor Taraftarı': 'Çaykur Rizespor', 'Alanyaspor Taraftarı': 'Alanyaspor', 'Kayserispor Taraftarı': 'Kayserispor',
      'Eyüpspor Taraftarı': 'Eyüpspor', 'Gençlerbirliği Taraftarı': 'Gençlerbirliği SK', 'Ankaragücü Taraftarı': 'MKE Ankaragücü',
      'Hatayspor Taraftarı': 'Hatayspor', 'Gaziantep FK Taraftarı': 'Gaziantep FK', 'Kocaelispor Taraftarı': 'Kocaelispor',
      'Mersin İdmanyurdu Taraftarı': 'Mersin İdmanyurdu', 'Adana Demirspor Taraftarı': 'Adana Demirspor', 'Amedspor Taraftarı': 'Amed SK',
      'Barcelona Taraftarı': 'FC Barcelona', 'Real Madrid Taraftarı': 'Real Madrid CF', 'Manchester United Taraftarı': 'Manchester United FC',
      'Liverpool Taraftarı': 'Liverpool FC', 'Bayern Münih Taraftarı': 'FC Bayern Münih', 'Juventus Taraftarı': 'Juventus FC',
      'Arsenal Taraftarı': 'Arsenal FC', 'Chelsea Taraftarı': 'Chelsea FC', 'Manchester City Taraftarı': 'Manchester City FC',
      'PSG Taraftarı': 'Paris Saint-Germain FC', 'Milan Taraftarı': 'AC Milan', 'Inter Taraftarı': 'Inter Milan',
      'Sağlık': 'Hemşire', 'Güvenlik': 'Polis', 'Satış / Ticaret': 'Ticaret', 'Kitapsever': 'Kitap', 'Sinemasever': 'Sinema',
      'Din görevlisi': 'İmam', 'Podcaster': 'Podcast', 'Youtuber': 'YouTuber', 'Gezgin': 'Gezgin', 'Seslendirmen': 'Seslendirme sanatçısı',
      'Kitap okumak': 'Okuma', 'Okumak': 'Okuma', 'Yazı yazmak': 'Yazarlık', 'Film izlemek': 'Film', 'Yemek yapmak': 'Mutfak',
      'Balık tutmak': 'Balık avı', 'Din / İnanç': 'Din', 'Saz / Bağlama': 'Bağlama', 'Zeka oyunları': 'Zeka oyunu'
    };
    function rbWikiUrl(ad) {
      ad = String(ad || '');
      var term = RB_WIKI[ad] || ad.replace(/ Burcu$/, ' burcu');
      return 'https://tr.wikipedia.org/wiki/Special:Search?search=' + encodeURIComponent(term) + '&go=Go';
    }

    function rbYzSatirlar(rz, p) {
      if (!rz || !rz.closest || !rz.closest('#author-box')) return;
      var old = document.getElementById('rb-yz-satirlar');
      if (old) old.remove();
      var box = document.getElementById('author-box'), orta = box ? box.querySelector('.orta') : null;
      var wrap = document.createElement('div');
      wrap.id = 'rb-yz-satirlar'; wrap.className = 'rb-yz-satirlar';
      var head = document.createElement('div'); head.className = 'rb-yz-kb';
      head.innerHTML = '<i class="fa-solid fa-id-card" aria-hidden="true"></i><span>KİŞİSEL BİLGİLER</span>';
      var grid = document.createElement('div'); grid.className = 'rb-yz-grid';
      var n = 0;
      ['br', 'tk', 'ms', 'hb', 'il', 'sp'].forEach(function (g) {
        var list = p.rozet[g] || [];
        if (!list.length) return;
        var row = document.createElement('div'); row.className = 'rb-yz-sr';
        var t = document.createElement('b'); t.className = 'rb-yz-st'; t.textContent = RB_YZ_BASLIK[g];
        var v = document.createElement('span'); v.className = 'rb-yz-sv';
        /* her değer kendi simgesiyle ve Vikipedi bağlantısıyla (yeni sekme, nofollow) */
        list.forEach(function (i) {
          var a = document.createElement('a'); a.className = 'rb-yz-it';
          a.href = rbWikiUrl(i.ad);
          a.target = '_blank'; a.rel = 'noopener noreferrer nofollow'; a.title = i.ad + ' hakkında bilgi';
          if (i._el) { var ic = document.createElement('span'); ic.className = 'badge'; ic.style.background = i._el.style.background; ic.innerHTML = i._el.innerHTML; ic.setAttribute('aria-hidden', 'true'); a.appendChild(ic); }
          a.setAttribute('data-tooltip', String(i.ad).replace(/^[^:]+:\s*/, '')); a.setAttribute('aria-label', String(i.ad)); if (!i._el) { var tx = document.createElement('span'); tx.textContent = String(i.ad).replace(/^[^:]+:\s*/, '').replace(/\s+Burcu$/i, ''); a.appendChild(tx); }
          v.appendChild(a);
        });
        row.appendChild(t); row.appendChild(v); grid.appendChild(row); n++;
      });
      if (n) { wrap.appendChild(head); wrap.appendChild(grid); (orta || rz.parentNode).appendChild(wrap); }
    }
    /* Kategori varsa "Kişisel bilgiler" bölümü her zaman gösterilir; kutu içeriğe göre uzar. */
    function rbYzDuzen() {
      var box = document.getElementById('author-box'), wrap = document.getElementById('rb-yz-satirlar');
      if (!box) return;
      box.classList.remove('rb-yz-satir');
      if (!wrap || !wrap.querySelector('.rb-yz-sr')) return;
      box.classList.add('rb-yz-satir');
    }
    if (!window.__rbYzDuzenL) {
      window.__rbYzDuzenL = 1;
      var rbYzT;
      var rbYzTick = function () { clearTimeout(rbYzT); rbYzT = setTimeout(rbYzDuzen, 80); };
      window.addEventListener('resize', rbYzTick);
      window.addEventListener('load', rbYzTick);
      document.addEventListener('load', function (e) { if (e.target && e.target.closest && e.target.closest('#author-box')) rbYzTick(); }, true);
    }

    function doldur(rz, ac, so, p, bos) {
      var yearText = String(p.kayit || '').trim();
      var dbtns = document.querySelectorAll('#author-box .donate-btn');
      for (var di = 0; di < dbtns.length; di++) {
        var dbtn = dbtns[di], bu = p.bagis || (document.getElementById('author-box') && document.getElementById('author-box').getAttribute('data-bagis')) || '/p/bagis.html';
        dbtn.setAttribute('href', bu);
        dbtn.setAttribute('data-rb-bagis', bu);
        if (/^https?:\/\//i.test(bu)) { dbtn.setAttribute('target', '_blank'); dbtn.setAttribute('rel', 'noopener noreferrer'); }
        else { dbtn.removeAttribute('target'); dbtn.removeAttribute('rel'); }
        if (!dbtn._rbBg) {
          dbtn._rbBg = 1;
          dbtn.addEventListener('click', function (ev) {
            var h = this.getAttribute('data-rb-bagis') || this.getAttribute('href') || '';
            if (/^https?:\/\//i.test(h)) { ev.preventDefault(); ev.stopPropagation(); window.open(h, '_blank', 'noopener'); }
          }, true);
        }
      }
      var foot = document.getElementById('rb-photo-foot');
      if (foot) {
        foot.innerHTML = '';
        var code = String(p.ulke || '').toLowerCase().replace(/[^a-z]/g, '').slice(0, 2);
        var validYear = /^(19|20)\d{2}$/.test(yearText);
        var validDate = /^(19|20)\d{2}$|^\d{2}\.\d{2}\.(19|20)\d{2}$/.test(yearText);
        if (code || validDate) {
          if (code) {
            var countryNames = { tr:'Türkiye', de:'Almanya', fr:'Fransa', gb:'Birleşik Krallık', us:'Amerika Birleşik Devletleri', az:'Azerbaycan', cy:'Kıbrıs', nl:'Hollanda', be:'Belçika', at:'Avusturya', ch:'İsviçre', it:'İtalya', es:'İspanya', ru:'Rusya', sa:'Suudi Arabistan' };
            var countryLabel = countryNames[code] || code.toUpperCase();
            var flag = code.toUpperCase().replace(/[A-Z]/g, function (x) { return String.fromCodePoint(127397 + x.charCodeAt(0)); });
            var country = document.createElement('a'); country.className = 'rb-photo-country'; country.innerHTML = '<span class="rb-photo-country-flag" aria-hidden="true">' + flag + '</span>'; country.setAttribute('aria-label', countryLabel); country.href = 'https://tr.wikipedia.org/wiki/' + encodeURIComponent(countryLabel.replace(/ /g, '_')); country.target = '_blank'; country.rel = 'noopener noreferrer nofollow'; country.title = countryLabel + ' hakkında bilgi'; country.style.textDecoration = 'none'; foot.appendChild(country);
            if (!validDate) { var cn = document.createElement('span'); cn.className = 'rb-photo-country-name'; cn.textContent = countryLabel; foot.appendChild(cn); }
          }
          if (validDate) { var yn = document.createElement('span'); yn.className = 'rb-photo-year-inline'; yn.textContent = yearText; foot.appendChild(yn); }
          foot.classList.add('rb-photo-foot-on');
        } else foot.classList.remove('rb-photo-foot-on');
      }
      function kap(elm, acik) {
        var p = elm && elm.parentNode;
        if (p && p.classList && p.classList.contains('rb-yz-panel')) p.style.display = acik ? '' : 'none';
      }
      var adEl = document.getElementById('author-name');
      if (adEl) {
        var eski = adEl.querySelector('.rb-yz-cinsiyet');
        if (eski) eski.remove();
        if (p.cinsiyet) {
          var cnEl = document.createElement('span');
          cnEl.className = 'rb-yz-cinsiyet';
          cnEl.style.background = p.cinsiyet.bg;
          cnEl.style.color = p.cinsiyet.bg;
          cnEl.setAttribute('data-tooltip', p.cinsiyet.ad);
          cnEl.setAttribute('aria-label', p.cinsiyet.ad);
          cnEl.setAttribute('tabindex', '0');
          var cnI = document.createElement('i');
          cnI.className = p.cinsiyet.ic;
          cnEl.appendChild(cnI);
          adEl.appendChild(cnEl);
        }
      }
      if (rz) {
        rz.innerHTML = '';
        var items = [];
        ['br', 'tk', 'ms', 'hb', 'il', 'sp'].forEach(function (g) { p.rozet[g].forEach(function (i) { items.push(i); }); });
        if (items.length) {
          rz.style.display = '';
          if (items.length > 6) rz.classList.add('rb-yz-cok');
          items.slice(0, 40).forEach(function (r) {
            var b = document.createElement('a');
            b.className = 'badge rb-yz-kod';
            b.href = rbWikiUrl(r.ad);
            b.target = '_blank'; b.rel = 'noopener noreferrer nofollow';
            b.title = r.ad + ' hakkında bilgi';
            b.style.background = r.bg;
            b.setAttribute('data-tooltip', r.ad);
            b.setAttribute('aria-label', r.ad);
            b.setAttribute('tabindex', '0');
            if (r.zod) { var z = document.createElement('span'); z.className = 'rb-yz-zod'; z.textContent = r.ic; b.appendChild(z); }
            else if (r.logo) {
              var logo = document.createElement('img'); logo.className = 'rb-team-crest'; logo.src = r.logo; logo.alt = ''; logo.loading = 'lazy'; logo.decoding = 'async'; logo.setAttribute('aria-hidden', 'true');
              logo.onerror = function () { var parent = this.parentNode; this.onerror = null; if (!parent) return; this.remove(); var fallback = document.createElement('i'); fallback.className = 'fas fa-futbol'; fallback.setAttribute('aria-hidden', 'true'); parent.appendChild(fallback); parent.classList.add('rb-team-logo-failed'); };
              b.appendChild(logo);
            } else { var i = document.createElement('i'); i.className = r.ic; b.appendChild(i); }
            r._el = b;
            rz.appendChild(b);
          });
          rbYzSatirlar(rz, p);
          kap(rz, true);
        } else { rz.style.display = 'none'; kap(rz, false); }
      }
      if (ac) {
        ac.textContent = p.metin || (p.var_ ? '' : (bos || ''));
        if (!p.metin && p.var_) ac.style.display = 'none';
        else if (p.metin) ac.style.display = '';
        else if (!bos) ac.style.display = 'none';
        kap(ac, ac.style.display !== 'none');
      }
      if (so) {
        so.innerHTML = '';
        if (p.links.length) {
          if (p.links.length > 6) so.classList.add('rb-yz-cok');
          p.links.forEach(function (l) {
            var a = document.createElement('a');
            a.href = l.url; a.target = '_blank'; a.rel = 'noopener nofollow';
            a.style.color = l.cl;
            a.setAttribute('data-tooltip', l.ad); a.setAttribute('aria-label', l.ad);
            var i = document.createElement('i'); i.className = l.ic; a.appendChild(i);
            so.appendChild(a);
          });
          so.style.display = '';
        } else so.style.display = 'none';
      }
      setTimeout(rbYzDuzen, 60); setTimeout(rbYzDuzen, 600); setTimeout(rbYzDuzen, 1800);
    }

    /* Hakkımda sayfasının kendisi: ham kodlar yerine tasarım */
    function sayfa() {
      if (!/rbarut33-hakkmda\.html$/.test(location.pathname)) return;
      var b = document.querySelector('.post-body');
      if (!b || b.getAttribute('data-rb-hk')) return;
      b.setAttribute('data-rb-hk', '1');
      var p = parse(htmlMetin(b.innerHTML));
      if (!p.var_) return; /* kod yoksa sayfanın kendi HTML'i (görsel, bağlantı, biçim) olduğu gibi kalır */
      var kart = document.createElement('div'); kart.className = 'rb-hk-kart';
      var rz = document.createElement('div'); rz.className = 'badge-row'; rz.id = 'rb-hk-rozet';
      var ac = document.createElement('div'); ac.className = 'description';
      var so = document.createElement('div'); so.className = 'alt author-social';
      var kisisel = document.createElement('div'); kisisel.className = 'rb-yz-panel rb-yz-kisisel';
      kisisel.appendChild(rz);
      var hak = document.createElement('div'); hak.className = 'rb-yz-panel rb-yz-hakkinda';
      hak.appendChild(ac);
      kart.appendChild(kisisel); kart.appendChild(hak); kart.appendChild(so);
      b.innerHTML = '';
      b.appendChild(kart);
      doldur(rz, ac, so, p, '');
      var kutu = document.getElementById('author-box');
      if (kutu) kutu.style.display = 'none';
    }

    function rbDefaultPhoto(u) { return !u || /blogblog\.com|\/b\d+-rounded|blank\.gif|\/profile\/default/i.test(u); }
    /* Şablon etiketi görseli vermezse yazarın Blogger profil görselini yazı akışından alır. */
    function rbFeedPhoto(cb) {
      var key = 'rbYzFoto', c = '';
      try { c = sessionStorage.getItem(key) || ''; } catch (e) {}
      if (c) { cb(c); return; }
      var pb = document.querySelector('[id^="post-body-"]');
      var pid = pb ? pb.id.replace('post-body-', '') : '';
      var url = pid ? ('/feeds/posts/default/' + encodeURIComponent(pid) + '?alt=json') : '/feeds/posts/default?alt=json&max-results=1';
      fetch(url, { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (j) {
        var e = j && (j.entry || (j.feed && j.feed.entry && j.feed.entry[0]));
        var im = e && e.author && e.author[0] && e.author[0].gd$image && e.author[0].gd$image.src;
        if (im) im = String(im).replace(/^\/\//, 'https://').replace(/^http:/, 'https:');
        if (im && !rbDefaultPhoto(im)) { try { sessionStorage.setItem(key, im); } catch (x) {} cb(im); } else cb('');
      }).catch(function () { cb(''); });
    }

    function run() {
      sayfa();
      var box = document.getElementById('author-box');
      if (!box || box.getAttribute('data-rb-yz')) return;
      box.setAttribute('data-rb-yz', '1');
      var prof = box.getAttribute('data-profil') || '';
      var ad = trn(box.getAttribute('data-ad') || '');
      /* Blogger profil URL'si gelmezse yazar adıyla sahipliği tanı. */
      var sahip = box.getAttribute('data-sahip') === '1' || prof.indexOf(OWNER) > -1 || ad === OWNER_NAME;
      if (!sahip) box.classList.add('rb-yz-yok');
      var profileUrl = box.getAttribute('data-profil') || '';
      try { if (profileUrl) { var profileParsed = new URL(profileUrl, location.href); if (!/^https?:$/.test(profileParsed.protocol)) profileUrl = ''; else profileUrl = profileParsed.href; } } catch (profileError) { profileUrl = ''; }
      if (!profileUrl && sahip) profileUrl = 'https://www.blogger.com/profile/' + OWNER;
      var fotoOriginal = box.getAttribute('data-foto') || '';
      var foto = fotoOriginal;
      var img = box.querySelector('.image-wrapper img');
      var blogIcon = (document.getElementById('rb-app-data') && document.getElementById('rb-app-data').getAttribute('data-simge')) || '';
      function setPhoto(u) {
        if (!img || !u) return;
        u = String(u).replace(/^\/\//, 'https://').replace(/^http:/, 'https:');
        fotoOriginal = u;
        img.setAttribute('data-rb-original', u);
        img.setAttribute('data-rb-original-retried', '1');
        img.style.display = '';
        if (img.parentNode && img.parentNode.classList) img.parentNode.classList.remove('rb-photo-failed');
        img.src = u.replace(/\/s\d+(-c)?\//, '/s600/').replace(/\/w\d+-h\d+(-[a-z]+)?\//, '/s600/').replace(/=s\d+(-c)?$/, '=s600');
        if (img.parentNode && img.parentNode.tagName === 'A') { img.parentNode.href = u; }
        else if (img.parentNode) {
          var pl = document.createElement('a'); pl.className = 'rb-yz-photo-link'; pl.href = u; pl.target = '_blank'; pl.rel = 'noopener noreferrer'; pl.title = 'Yazar görselini aç';
          img.parentNode.insertBefore(pl, img); pl.appendChild(img);
        }
      }
      if (img) {
        var originalSrc = fotoOriginal.replace(/^http:/, 'https:');
        img.setAttribute('data-rb-original', originalSrc);
        img.onerror = function () {
          var original = this.getAttribute('data-rb-original') || '';
          if (original && this.getAttribute('data-rb-original-retried') !== '1' && this.src !== original) {
            this.setAttribute('data-rb-original-retried','1'); this.src = original; return;
          }
          if (this.getAttribute('data-rb-feed-tried') !== '1') {
            this.setAttribute('data-rb-feed-tried', '1');
            var self = this;
            rbFeedPhoto(function (u) {
              if (u && u !== self.getAttribute('data-rb-original')) setPhoto(u);
              else if (blogIcon) { self.setAttribute('data-rb-favicon-used', '1'); self.src = blogIcon; }
              else { self.parentNode.classList.add('rb-photo-failed'); self.style.display = 'none'; }
            });
            return;
          }
          if (blogIcon && this.src !== blogIcon) { this.setAttribute('data-rb-favicon-used','1'); this.src = blogIcon; return; }
          this.parentNode.classList.add('rb-photo-failed'); this.style.display='none';
        };
        if (rbDefaultPhoto(fotoOriginal)) {
          rbFeedPhoto(function (u) {
            if (u) setPhoto(u);
            else if (!fotoOriginal && blogIcon) img.src = blogIcon;
          });
        }
        var authorAlt = box.getAttribute('data-ad'); if (authorAlt) img.alt = authorAlt;
      }
      if (profileUrl) {
        var nameNode = box.querySelector('#rb-yz-ad');
        if (nameNode && nameNode.parentNode && nameNode.parentNode.tagName !== 'A') {
          var nameLink = document.createElement('a'); nameLink.className = 'rb-yz-profile-link'; nameLink.href = profileUrl; nameLink.target = '_blank'; nameLink.rel = 'author noopener noreferrer'; nameLink.title = /blogger\.com/i.test(profileUrl) ? 'Blogger profilini aç' : 'Yazarın tüm yazıları';
          nameNode.parentNode.replaceChild(nameLink, nameNode); nameLink.appendChild(nameNode);
        }
      }
      /* Fotoğrafın bağlantısı profil sayfasına değil, Blogger'dan alınan asıl görsel URL'sine gider. */
      if (fotoOriginal && img && img.parentNode && img.parentNode.tagName !== 'A') {
        var photoLink = document.createElement('a'); photoLink.className = 'rb-yz-photo-link'; photoLink.href = fotoOriginal.replace(/^http:/, 'https:'); photoLink.target = '_blank'; photoLink.rel = 'noopener noreferrer'; photoLink.title = 'Yazar görselini aç'; photoLink.setAttribute('aria-label', 'Yazar görselinin asıl dosyasını aç');
        img.parentNode.insertBefore(photoLink, img); photoLink.appendChild(img);
      }
      if (foto && img) {
        foto = foto.replace(/^http:/, 'https:');
        foto = foto.replace(/\/s\d+(-c)?\//, '/s600/').replace(/=s\d+(-c)?$/, '=s600');
        img.src = foto;
      }
      var aboutRaw = box.getAttribute('data-hakkinda') || '';
      if (!aboutRaw.trim()) {
        var aboutSource = box.querySelector('#rb-author-about-source');
        if (aboutSource) aboutRaw = aboutSource.innerHTML || aboutSource.textContent || '';
      }
      if (!aboutRaw.trim()) {
        var bloggerBio = document.querySelector('.post-footer .author-profile .author-desc') ||
                         document.querySelector('.author-profile .author-desc') ||
                         document.querySelector('.author-desc');
        if (bloggerBio) aboutRaw = bloggerBio.innerHTML || bloggerBio.textContent || '';
      }
      var profil = htmlMetin(aboutRaw);
      var rz = document.getElementById('rb-yz-rozet'), ac = document.getElementById('rb-yz-aciklama'), so = document.getElementById('rb-yz-sosyal');
      var BOS = '';
      function ciz() { doldur(rz, ac, so, parse(profil), BOS); }
      ciz();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
    try { if (window.MutationObserver) new MutationObserver(run).observe(document.body, { childList: true, subtree: true }); } catch (e) {}
})();
//]]>