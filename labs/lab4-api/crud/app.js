const form = document.getElementById("productForm");
const msg = document.getElementById("msg");
let products = [];

function showMessage(text, isError) {
    msg.textContent = text;
    msg.style.color = isError ? "red" : "green";
}

function loadProducts() {
    fetch("read.php")
        .then(res => res.json())
        .then(data => {
            products = data.items;
            document.getElementById("total").textContent = data.item_count;
            let body = document.getElementById("tableBody");
            body.innerHTML = "";

            if (products.length == 0) {
                body.innerHTML = "<tr><td colspan='6'>No products yet</td></tr>";
                return;
            }

            products.forEach(p => {
                let tr = document.createElement("tr");
                tr.innerHTML = `<td>${p.id}</td><td></td><td></td><td>$${p.price}</td><td></td>
                    <td><button onclick="editProduct(${p.id})">Edit</button>
                        <button onclick="deleteProduct(${p.id})">Delete</button></td>`;
                tr.children[1].textContent = p.name;
                tr.children[2].textContent = p.category;
                tr.children[4].textContent = p.warranty || "-";
                body.appendChild(tr);
            });
        })
        .catch(() => showMessage("Could not load products", true));
}

form.addEventListener("submit", function (e) {
    e.preventDefault();

    let product = {
        id: document.getElementById("id").value,
        name: document.getElementById("name").value,
        category: document.getElementById("category").value,
        price: document.getElementById("price").value,
        warranty: document.getElementById("warranty").value
    };

    let isEdit = product.id != "";

    fetch(isEdit ? "update.php" : "create.php", {
        method: isEdit ? "PUT" : "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(product)
    })
        .then(res => res.json().then(data => ({ ok: res.ok, data: data })))
        .then(result => {
            if (!result.ok) {
                showMessage(result.data.error, true);
                return;
            }
            showMessage(result.data.message, false);
            resetForm();
            loadProducts();
        })
        .catch(() => showMessage("Request failed", true));
});

function editProduct(id) {
    let p = products.find(x => x.id == id);
    document.getElementById("id").value = p.id;
    document.getElementById("name").value = p.name;
    document.getElementById("category").value = p.category;
    document.getElementById("price").value = p.price;
    document.getElementById("warranty").value = p.warranty || "";
    document.getElementById("saveBtn").textContent = "Update Product";
}

function deleteProduct(id) {
    if (!confirm("Delete this product?")) return;

    fetch("delete.php?id=" + id, { method: "DELETE" })
        .then(res => res.json())
        .then(data => {
            if (data.error) showMessage(data.error, true);
            else showMessage(data.message, false);
            loadProducts();
        });
}

function resetForm() {
    form.reset();
    document.getElementById("id").value = "";
    document.getElementById("saveBtn").textContent = "Add Product";
}

loadProducts();
