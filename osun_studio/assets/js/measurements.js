function showForm(gender) {
    const maleForm = document.getElementById('male-form');
    const femaleForm = document.getElementById('female-form');
    const maleBtn = document.getElementById('male-btn');
    const femaleBtn = document.getElementById('female-btn');
    const genderInput = document.getElementById('gender');

    if (gender === 'male') {
        maleForm.style.display = 'block';
        femaleForm.style.display = 'none';
        maleBtn.classList.add('active');
        femaleBtn.classList.remove('active');
        genderInput.value = 'male';
    } else {
        maleForm.style.display = 'none';
        femaleForm.style.display = 'block';
        maleBtn.classList.remove('active');
        femaleBtn.classList.add('active');
        genderInput.value = 'female';
    }
}

// Set the initial state based on the default hidden input value
document.addEventListener('DOMContentLoaded', () => {
    const initialGender = document.getElementById('gender').value;
    showForm(initialGender);
});