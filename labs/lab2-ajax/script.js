var allUsers = [];

function loadUsers() {
    let list = document.getElementById("userList");
    let status = document.getElementById("status");

    list.innerHTML = "";
    status.textContent = "Loading...";

    fetch("https://jsonplaceholder.typicode.com/users")
        .then(response => response.json())
        .then(data => {
            allUsers = data;
            status.textContent = "";
            showUsers(allUsers);
        })
        .catch(error => {
            status.textContent = "Could not load users. Check your internet connection.";
            console.error(error);
        });
}

function showUsers(users) {
    let list = document.getElementById("userList");
    list.innerHTML = "";

    if (users.length == 0) {
        list.innerHTML = "<li>No user found</li>";
        return;
    }

    users.forEach(user => {
        let li = document.createElement("li");
        li.textContent = user.name + " (" + user.email + ")";
        list.appendChild(li);
    });
}

function filterUsers() {
    let text = document.getElementById("search").value.toLowerCase();
    let filtered = allUsers.filter(user => user.name.toLowerCase().includes(text));
    showUsers(filtered);
}
