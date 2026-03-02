(() => {
  const signInButton = document.querySelector("#sign-in-btn");
  const signUpButton = document.querySelector("#sign-up-btn");
  const container = document.querySelector(".container");

  if (signUpButton && container) {
    signUpButton.addEventListener("click", () => {
      container.classList.add("sign-up-mode");
    });
  }

  if (signInButton && container) {
    signInButton.addEventListener("click", () => {
      container.classList.remove("sign-up-mode");
    });
  }

  const passwordInput = document.getElementById("passwordInput");
  const passwordStrength = document.getElementById("passwordStrength");
  const passwordConfirmInput = document.getElementById("field2");
  const confirmResult = document.getElementById("result");

  if (passwordInput && passwordStrength) {
    passwordInput.addEventListener("input", () => {
      const strength = getPasswordStrength(passwordInput.value);
      passwordStrength.textContent = getStrengthText(strength);
      passwordStrength.className = getStrengthClass(strength);
    });
  }

  if (passwordInput && passwordConfirmInput && confirmResult) {
    const checkFields = () => {
      const value1 = passwordInput.value;
      const value2 = passwordConfirmInput.value;

      confirmResult.textContent = value1 === value2 ? "" : "Entrez un mot de passe identique !";
    };

    passwordInput.addEventListener("input", checkFields);
    passwordConfirmInput.addEventListener("input", checkFields);
  }

  function getPasswordStrength(password) {
    if (password.length < 6) return 0;
    if (password.length < 10) return 1;
    return 2;
  }

  function getStrengthText(strength) {
    switch (strength) {
      case 0:
        return "Mot de passe Faible";
      case 1:
        return "Mot de passe Moyen";
      case 2:
        return "Mot de passe Fort";
      default:
        return "";
    }
  }

  function getStrengthClass(strength) {
    switch (strength) {
      case 0:
        return "weak";
      case 1:
        return "medium";
      case 2:
        return "strong";
      default:
        return "";
    }
  }
})();
