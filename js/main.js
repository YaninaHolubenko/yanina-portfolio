// Typing effect in the hero;
const typedText = document.querySelector("#typed-text");
const fullText = typedText.getAttribute("data-text");
let letterCount = 0;

const typeNextLetter = () => {
  letterCount++;
  typedText.textContent = fullText.slice(0, letterCount);

  if (letterCount < fullText.length) {
    setTimeout(typeNextLetter, 80);
  }
};

// Preloader;
window.addEventListener("load", () => {
  document.querySelector("#preloader").classList.add("is-hidden");
  document.body.classList.add("is-loaded");
  setTimeout(typeNextLetter, 1400);

  // Animation on scroll (AOS);
  AOS.init({
    duration: 600,
    easing: "ease-in-out",
    once: true,
    mirror: false
  });
});

// Burger menu;
const burger = document.querySelector(".burger");
const burgerIcon = burger.querySelector("i");
const nav = document.querySelector("#primary-nav");
const menuLinks = document.querySelectorAll(".nav-list a");

const closeMenu = () => {
  nav.classList.remove("is-open");
  burgerIcon.classList.remove("bi-x");
  burgerIcon.classList.add("bi-list");
};

burger.addEventListener("click", () => {
  nav.classList.toggle("is-open");
  burgerIcon.classList.toggle("bi-list");
  burgerIcon.classList.toggle("bi-x");
});

// Close the menu after a click on a link;
menuLinks.forEach((link) => {
  link.addEventListener("click", closeMenu);
});

// Close the menu after a click outside of it;
document.addEventListener("click", (event) => {
  const isInsideMenu = event.target.closest(".burger, #primary-nav");

  if (!isInsideMenu) {
    closeMenu();
  }
});

// Send the contact form with AJAX (fetch);
const contactForm = document.querySelector("#contact-form");
const contactSubmit = document.querySelector("#contact-submit");
const contactLoading = document.querySelector("#contact-loading");
const contactError = document.querySelector("#contact-error");
const contactSent = document.querySelector("#contact-sent");
const contactFields = contactForm.querySelectorAll(".form-control");
const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

const checkContactForm = () => {
  const errors = {};
  const name = document.querySelector("#contact-name").value.trim();
  const email = document.querySelector("#contact-email").value.trim();
  const subject = document.querySelector("#contact-subject").value.trim();
  const message = document.querySelector("#contact-message").value.trim();

  if (name === "") {
    errors.name = "Please enter your name.";
  } else if (name.length > 100) {
    errors.name = "Your name must be 100 characters or fewer.";
  }

  if (email === "") {
    errors.email = "Please enter your email address.";
  } else if (email.length > 100) {
    errors.email = "Your email address must be 100 characters or fewer.";
  } else if (!emailPattern.test(email)) {
    errors.email = "Please enter a valid email address, for example name@example.com.";
  }

  if (subject === "") {
    errors.subject = "Please enter a subject.";
  } else if (subject.length > 100) {
    errors.subject = "The subject must be 100 characters or fewer.";
  }

  if (message === "") {
    errors.message = "Please enter your message.";
  } else if (message.length > 5000) {
    errors.message = "Your message must be 5000 characters or fewer.";
  }

  return errors;
};

const showFieldErrors = (errors) => {
  contactFields.forEach((field) => {
    const feedback = field.nextElementSibling;

    if (errors[field.name]) {
      field.classList.add("is-invalid");
      feedback.textContent = errors[field.name];
    } else {
      field.classList.remove("is-invalid");
      feedback.textContent = "";
    }
  });
};

contactFields.forEach((field) => {
  field.addEventListener("input", () => {
    field.classList.remove("is-invalid");
  });
});

contactForm.addEventListener("submit", (event) => {
  event.preventDefault();

  contactError.classList.add("d-none");
  contactSent.classList.add("d-none");

  const errors = checkContactForm();
  showFieldErrors(errors);

  if (Object.keys(errors).length > 0) {
    return;
  }

  contactSubmit.disabled = true;
  contactLoading.classList.remove("d-none");

  fetch("php/sendMail.php", {
    method: "POST",
    body: new FormData(contactForm)
  })
    .then((response) => response.json())
    .then((result) => {
      if (result.status.code == 200) {
        contactSent.classList.remove("d-none");
        contactForm.reset();
      } else {
        contactError.textContent = result.status.description;
        contactError.classList.remove("d-none");
      }
    })
    .catch(() => {
      contactError.textContent = "Your message could not be sent. Please check your connection and try again.";
      contactError.classList.remove("d-none");
    })
    .finally(() => {
      contactLoading.classList.add("d-none");
      contactSubmit.disabled = false;
    });
});

// Scroll top button;
const scrollTopButton = document.querySelector(".scroll-top");

const toggleScrollTop = () => {
  if (window.scrollY > 100) {
    scrollTopButton.classList.add("active");
  } else {
    scrollTopButton.classList.remove("active");
  }
};

scrollTopButton.addEventListener("click", (event) => {
  event.preventDefault();
  window.scrollTo({ top: 0, behavior: "smooth" });
});

window.addEventListener("load", toggleScrollTop);
document.addEventListener("scroll", toggleScrollTop);