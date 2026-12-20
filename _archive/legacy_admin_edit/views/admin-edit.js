document.querySelector('form').addEventListener('submit', function (e) {
  var password = document.querySelector('[name="password"]').value;
  var confirm  = document.querySelector('[name="confirm"]').value;
  var email    = document.querySelector('[name="email"]').value;

  if (!email.includes('@')) {
    alert('Please enter a valid email.');
    e.preventDefault();
  } else if (password !== confirm) {
    alert('Passwords do not match.');
    e.preventDefault();
  }
});