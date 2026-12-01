const API = "https://api.nbp.pl/api/exchangerates/tables/A/";
const wanted = ["USD", "EUR", "GBP", "CNY", "ZAR"];

function showRates(date, rows) {
    let html = "<p>Rates for " + date + "</p><table><tr><th>Code</th><th>Currency</th><th>Mid rate (PLN)</th></tr>";
    rows.forEach(r => {
        html += "<tr><td>" + r.code + "</td><td>" + r.currency + "</td><td>" + r.mid + "</td></tr>";
    });
    html += "</table>";
    document.getElementById("rates").innerHTML = html;
}

function loadRatesJSON() {
    let status = document.getElementById("rateStatus");
    status.textContent = "Loading JSON...";
    document.getElementById("rates").innerHTML = "";

    fetch(API + "?format=json")
        .then(res => res.json())
        .then(data => {
            status.textContent = "Loaded from JSON";
            let rows = data[0].rates.filter(r => wanted.includes(r.code));
            showRates(data[0].effectiveDate, rows);
        })
        .catch(err => {
            status.innerHTML = "<span class='err'>Failed to load JSON</span>";
            console.log(err);
        });
}

function loadRatesXML() {
    let status = document.getElementById("rateStatus");
    status.textContent = "Loading XML...";
    document.getElementById("rates").innerHTML = "";

    fetch(API + "?format=xml")
        .then(res => res.text())
        .then(text => {
            let xml = new DOMParser().parseFromString(text, "application/xml");
            let date = xml.getElementsByTagName("EffectiveDate")[0].textContent;
            let rates = xml.getElementsByTagName("Rate");
            let rows = [];

            for (let i = 0; i < rates.length; i++) {
                let code = rates[i].getElementsByTagName("Code")[0].textContent;
                if (wanted.includes(code)) {
                    rows.push({
                        code: code,
                        currency: rates[i].getElementsByTagName("Currency")[0].textContent,
                        mid: rates[i].getElementsByTagName("Mid")[0].textContent
                    });
                }
            }
            status.textContent = "Loaded from XML";
            showRates(date, rows);
        })
        .catch(err => {
            status.innerHTML = "<span class='err'>Failed to load XML</span>";
            console.log(err);
        });
}

function loadBookJSON() {
    let list = document.getElementById("books");
    let status = document.getElementById("bookStatus");
    list.innerHTML = "";
    status.textContent = "Loading...";

    fetch("data.json")
        .then(res => res.json())
        .then(book => {
            status.textContent = "From data.json:";
            let li = document.createElement("li");
            li.textContent = book.title + " by " + book.author;
            list.appendChild(li);
        })
        .catch(err => status.innerHTML = "<span class='err'>Could not load data.json</span>");
}

function loadBooksXML() {
    let list = document.getElementById("books");
    let status = document.getElementById("bookStatus");
    list.innerHTML = "";
    status.textContent = "Loading...";

    fetch("data.xml")
        .then(res => res.text())
        .then(text => {
            let xml = new DOMParser().parseFromString(text, "application/xml");
            let books = xml.getElementsByTagName("book");
            status.textContent = "From data.xml:";

            for (let i = 0; i < books.length; i++) {
                let title = books[i].getElementsByTagName("title")[0].textContent;
                let author = books[i].getElementsByTagName("author")[0].textContent;
                let li = document.createElement("li");
                li.textContent = title + " by " + author;
                list.appendChild(li);
            }
        })
        .catch(err => status.innerHTML = "<span class='err'>Could not load data.xml</span>");
}
