document.addEventListener("DOMContentLoaded", function () {
  const categories = ["clarte", "rythme", "qualite", "support"];

  categories.forEach((cat) => {
    const stars = document.querySelectorAll(`.star-rating-${cat} i`);
    const input = document.getElementById(cat);

    stars.forEach((star) => {
      star.addEventListener("click", function () {
        const rating = this.getAttribute("data-rating");
        input.value = rating; // ✅ Stocke la note dans l’input caché

        // Met à jour l'affichage visuel
        stars.forEach((s) => {
          s.classList.remove("text-warning");
        });
        for (let i = 0; i < rating; i++) {
          stars[i].classList.add("text-warning");
        }
      });
    });
  });
});

document
  .getElementById("togglePassword")
  .addEventListener("click", function () {
    const input = document.getElementById("password");
    const icon = this.querySelector("i");
    if (input.type === "password") {
      input.type = "text";
      icon.classList.remove("bi-eye");
      icon.classList.add("bi-eye-slash");
    } else {
      input.type = "password";
      icon.classList.remove("bi-eye-slash");
      icon.classList.add("bi-eye");
    }
  });

