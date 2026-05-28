function togglePassword(inputId, iconElem) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        iconElem.style.color = '#2ecc71';
    } else {
        input.type = 'password';
        iconElem.style.color = '#888';
    }
} 