function login() {
    let username = document.getElementById("username").value.trim();
    let password = document.getElementById("password").value;
    let error = document.getElementById("error");

    if (username == "" || password == "") {
        error.style.color = "red";
        error.textContent = "Please enter your username and password";
        return false;
    }

    error.style.color = "green";
    error.textContent = "Welcome, " + username + "!";
    return false;
}
