// ===================================================
//  DELPHI: скрипт сайту
//  Що тут є:
//   1. перемикач теми (світла / темна)
//   2. модальні вікна (квиток, програми, фото, відео, відгуки)
//   3. форма замовлення квитка (відправка на api/book.php)
//   4. копіювання електронної пошти
// ===================================================

var ov = document.getElementById("ov");         // темний фон за вікном
var modal = document.getElementById("modal");   // саме вікно
var PRICE = 250;                                // ціна одного квитка, грн
var times = ["12:00", "15:00", "18:00"];        // час сеансів


// ---------- 1. ТЕМА ----------

var themeBtn = document.getElementById("themeBtn");

// при завантаженні сторінки беремо тему, яку користувач обрав раніше
try {
  var saved = localStorage.getItem("delphi-theme");
  if (saved) {
    document.documentElement.setAttribute("data-theme", saved);
  }
} catch (e) {
  // localStorage може бути вимкнений, тоді просто нічого не робимо
}

themeBtn.addEventListener("click", function () {
  var root = document.documentElement;
  var current = root.getAttribute("data-theme");

  // якщо тема ще не обрана, дивимось на налаштування системи
  if (!current) {
    current = matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  }

  var next = (current === "dark") ? "light" : "dark";
  root.setAttribute("data-theme", next);

  try {
    localStorage.setItem("delphi-theme", next);
  } catch (e) {}
});


// ---------- 2. МОДАЛЬНІ ВІКНА ----------

// верхня частина вікна: підпис і кнопка "закрити"
function modalHeader(label) {
  return '<div class="mtop"><span class="eyebrow">' + label + '</span>' +
         '<button class="x" data-close aria-label="Закрити">×</button></div>';
}

// слово "квиток" у правильній формі (1 квиток, 2 квитки, 5 квитків)
function ticketWord(n) {
  if (n === 1) return "квиток";
  if (n < 5) return "квитки";
  return "квитків";
}

// вікно однієї програми (шоу, плавання, свята): вони майже однакові
function programView(label, title, text, rowName, rowValue, button) {
  return modalHeader(label) +
    '<h2 id="mTitle">' + title + '</h2>' +
    '<p class="sub">' + text + '</p>' +
    '<div class="kv"><span>' + rowName + '</span><b>' + rowValue + '</b></div>' +
    '<div class="actions">' + button + '</div>';
}

// кожне вікно це функція, яка повертає HTML-текст
var VIEWS = {

  // форма замовлення квитка
  ticket: function (selectedTime) {
    // кнопки часу
    var timeButtons = "";
    for (var i = 0; i < times.length; i++) {
      var pressed = (times[i] === (selectedTime || "15:00"));
      timeButtons += '<button type="button" aria-pressed="' + pressed + '" data-t="' + times[i] + '">' + times[i] + '</button>';
    }

    // список кількості квитків від 1 до 8
    var qtyOptions = "";
    for (var n = 1; n <= 8; n++) {
      qtyOptions += '<option value="' + n + '">' + n + ' ' + ticketWord(n) + '</option>';
    }

    return modalHeader("Квитки · Бронювання") +
      '<h2 id="mTitle">Купити квиток</h2>' +
      '<p class="sub">Шоу з дельфінами · від ' + PRICE + ' грн за квиток</p>' +
      '<form id="tf" novalidate><div style="display:grid;gap:12px">' +
        '<div class="f2">' +
          '<label class="f" for="tDate">Дата візиту<input id="tDate" type="date"></label>' +
          '<label class="f" for="tQty">Кількість квитків<select id="tQty">' + qtyOptions + '</select></label>' +
        '</div>' +
        '<div class="f"><span>Час сеансу</span><div class="times" id="tTimes">' + timeButtons + '</div></div>' +
        '<div class="f2">' +
          '<label class="f" for="tName">Ім\'я<input id="tName" type="text" placeholder="Ваше ім\'я" autocomplete="name"></label>' +
          '<label class="f" for="tMail">Електронна пошта<input id="tMail" type="email" placeholder="name@example.com" autocomplete="email"></label>' +
        '</div>' +
        // приховане поле: його бачать тільки боти, людина його не заповнить
        '<input type="text" id="tWebsite" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">' +
        '<div class="kv"><span>Орієнтовна вартість</span><b id="tSum">від ' + PRICE + ' грн</b></div>' +
        '<p class="err" id="tErr" role="alert"></p>' +
        '<div class="actions"><button class="btn" type="submit">Надіслати заявку</button></div>' +
        '<p class="small">Оплата зараз не потрібна. Бронювання дійсне після підтвердження.</p>' +
      '</div></form>';
  },

  // вікно "Заявку надіслано"
  sent: function (data) {
    return modalHeader("Квитки · Підтвердження") +
      '<svg class="check" viewBox="0 0 56 56" aria-hidden="true"><circle cx="28" cy="28" r="27"/><path d="M17 29l8 8 15-17"/></svg>' +
      '<h2 id="mTitle">Заявку надіслано</h2>' +
      '<div class="kv"><span>Статус заявки</span><b>Очікує підтвердження</b></div>' +
      '<div class="kv"><span>' + data.date + ' · ' + data.time + '</span><b>' + data.qty + ' кв. · від ' + (PRICE * data.qty) + ' грн</b></div>' +
      '<p class="sub">Коли дельфінарій підтвердить наявність місць, ви отримаєте лист із деталями бронювання.</p>' +
      '<div class="actions"><a class="btn" href="afisha.html">Повернутися до афіші</a></div>';
  },

  // три програми
  "prog-show": function () {
    return programView("Програма 01 · Шоу", "Шоу з дельфінами",
      "Яскрава програма для дітей і дорослих. Оберіть один із найближчих сеансів.",
      "Квиток", "від " + PRICE + " грн",
      '<button class="btn" data-open="ticket">Обрати сеанс</button>');
  },
  "prog-swim": function () {
    return programView("Програма 02 · Плавання", "Плавання з дельфінами",
      "Зустріч із дельфінами у воді в супроводі тренера. Під час запису уточніть доступні дати, вартість та умови участі.",
      "Умови", "попередній запис",
      '<a class="btn" href="contacts.html">Перейти до контактів</a>');
  },
  "prog-party": function () {
    return programView("Програма 03 · Свята", "Дитячі свята і групи",
      "Плануєте візит класом або компанією? Напишіть бажану дату й кількість гостей, щоб уточнити умови.",
      "Умови", "за запитом",
      '<a class="btn" href="contacts.html">Перейти до контактів</a>');
  },

  // галерея
  photo: function () {
    return modalHeader("Галерея · Фото") +
      '<h2 id="mTitle">Фото</h2>' +
      '<div class="photo"><img src="images/gallery.jpg" alt="Дельфін під водою"></div>' +
      '<p class="small">Дельфін під водою · ілюстративне фото</p>';
  },
  video: function () {
    return modalHeader("Галерея · Відео") +
      '<h2 id="mTitle">Відео</h2>' +
      '<div class="photo"><img src="images/hero.jpg" alt="Відео з дельфінами" style="object-position:30% 50%"><span class="play"></span></div>' +
      '<div class="kv"><span>Відео шоу</span><b>Ще не додано</b></div>' +
      '<div class="actions"><button class="btn ghost plain" data-close>Закрити</button></div>';
  },
  reviews: function () {
    return modalHeader("Галерея · Відгуки") +
      '<h2 id="mTitle">Відгуки</h2>' +
      '<div class="kv"><span>Відгуки відвідувачів</span><b>Поки немає</b></div>' +
      '<div class="empty">Тут з\'являться відгуки гостей після публікації.</div>' +
      '<div class="actions"><button class="btn ghost plain" data-close>Закрити</button></div>';
  }
};

// відкрити вікно за назвою
function openModal(name, arg) {
  if (!VIEWS[name]) return;   // такого вікна немає

  // фото і відео показуємо у ширшому вікні
  if (name === "photo" || name === "video") {
    modal.className = "modal wide";
  } else {
    modal.className = "modal";
  }

  modal.innerHTML = VIEWS[name](arg);
  ov.hidden = false;

  if (name === "ticket") {
    initTicket();
  }

  // ставимо фокус на перший елемент, щоб працювала клавіатура
  var first = modal.querySelector("input, button, a");
  if (first) first.focus({ preventScroll: true });
}

// закрити вікно
function closeModal() {
  ov.hidden = true;
  modal.innerHTML = "";
}


// ---------- 3. ФОРМА КВИТКА ----------

function initTicket() {
  var dateInput = document.getElementById("tDate");
  var qtySelect = document.getElementById("tQty");
  var sumText = document.getElementById("tSum");
  var timesBox = document.getElementById("tTimes");
  var form = document.getElementById("tf");

  // сьогоднішня дата у форматі РРРР-ММ-ДД
  var now = new Date();
  var month = String(now.getMonth() + 1).padStart(2, "0");
  var day = String(now.getDate()).padStart(2, "0");
  var today = now.getFullYear() + "-" + month + "-" + day;

  dateInput.min = today;     // не можна обрати минулу дату
  dateInput.value = today;

  // при зміні кількості оновлюємо суму
  qtySelect.addEventListener("change", function () {
    sumText.textContent = "від " + (PRICE * parseInt(qtySelect.value, 10)) + " грн";
  });

  // вибір часу: натиснута кнопка стає активною, інші ні
  timesBox.addEventListener("click", function (e) {
    var btn = e.target.closest("button[data-t]");
    if (!btn) return;

    var all = timesBox.querySelectorAll("button");
    for (var i = 0; i < all.length; i++) {
      all[i].setAttribute("aria-pressed", "false");
    }
    btn.setAttribute("aria-pressed", "true");
  });

  // відправка форми
  form.addEventListener("submit", function (e) {
    e.preventDefault();   // щоб сторінка не перезавантажувалась

    var name = document.getElementById("tName").value.trim();
    var mail = document.getElementById("tMail").value.trim();
    var err = document.getElementById("tErr");

    // перевірки: якщо щось не так, показуємо помилку і виходимо
    if (!dateInput.value) {
      err.textContent = "Оберіть дату візиту.";
      return;
    }
    if (!name) {
      err.textContent = "Вкажіть ім'я.";
      return;
    }
    // проста перевірка пошти: щось@щось.щось
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail)) {
      err.textContent = "Введіть коректну адресу електронної пошти.";
      return;
    }

    var qty = parseInt(qtySelect.value, 10);
    var time = timesBox.querySelector('[aria-pressed="true"]').getAttribute("data-t");

    // блокуємо кнопку, щоб не натиснули двічі
    var submitBtn = form.querySelector('button[type="submit"]');
    err.textContent = "";
    submitBtn.disabled = true;
    submitBtn.textContent = "Надсилаємо…";

    // повертає кнопку в початковий стан і показує помилку
    function showError(text) {
      err.textContent = text;
      submitBtn.disabled = false;
      submitBtn.textContent = "Надіслати заявку";
    }

    // дані, які підемо на сервер
    var data = {
      date: dateInput.value,
      time: time,
      qty: qty,
      name: name,
      email: mail,
      website: document.getElementById("tWebsite").value
    };

    // відправляємо на PHP
    fetch("api/book.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data)
    })
      .then(function (response) {
        // якщо сервер відповів не JSON, робимо свою помилку
        return response.json().catch(function () {
          return { ok: false, error: "Помилка сервера. Спробуйте пізніше." };
        });
      })
      .then(function (result) {
        if (!result.ok) {
          showError(result.error || "Не вдалося надіслати заявку.");
          return;
        }

        // успіх: показуємо вікно підтвердження (дата в форматі ДД.ММ.РРРР)
        var p = dateInput.value.split("-");
        modal.innerHTML = VIEWS.sent({
          date: p[2] + "." + p[1] + "." + p[0],
          time: time,
          qty: qty
        });
      })
      .catch(function () {
        // сюди потрапляємо, якщо сервер взагалі недоступний
        showError("Немає зв'язку із сервером. Перевірте інтернет і спробуйте ще раз.");
      });
  });
}


// ---------- ОДИН обробник кліків для всього сайту ----------

document.addEventListener("click", function (e) {
  // кнопка з data-open відкриває вікно
  var opener = e.target.closest("[data-open]");
  if (opener) {
    e.preventDefault();
    openModal(opener.getAttribute("data-open"), opener.getAttribute("data-time"));
    return;
  }

  // кнопка з data-close або клік по темному фону закриває вікно
  if (e.target.closest("[data-close]") || e.target === ov) {
    closeModal();
  }
});

// клавіша Escape теж закриває вікно
document.addEventListener("keydown", function (e) {
  if (e.key === "Escape") closeModal();
});


// ---------- 4. КОПІЮВАННЯ ПОШТИ (сторінка "Контакти") ----------

var copyBtn = document.getElementById("copyMail");

if (copyBtn) {   // ця кнопка є тільки на сторінці контактів
  copyBtn.addEventListener("click", function () {
    var email = "delphi.info@gmail.com";
    var oldText = copyBtn.textContent;

    navigator.clipboard.writeText(email).then(function () {
      copyBtn.textContent = "Скопійовано";
      setTimeout(function () {
        copyBtn.textContent = oldText;
      }, 1600);
    }).catch(function () {
      // якщо копіювання не вдалося, виділяємо адресу, щоб скопіювати вручну
      var range = document.createRange();
      range.selectNodeContents(document.getElementById("mailText"));
      var sel = getSelection();
      sel.removeAllRanges();
      sel.addRange(range);
    });
  });
}
