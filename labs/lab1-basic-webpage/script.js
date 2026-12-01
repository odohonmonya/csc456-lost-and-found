function changeText() {
    document.getElementById("message").innerText =
        "You just used JavaScript to change this text!";
}

// lab challenge: change page background on click
var colors = ["#f2f2f2", "#ffeaa7", "#81ecec", "#fab1a0", "#a29bfe", "#55efc4"];
var current = 0;

function changeBackground() {
    current = (current + 1) % colors.length;
    document.body.style.backgroundColor = colors[current];
}
