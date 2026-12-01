/**
 * The register page, when an account wasn't created: the title says so and
 * focus moves to the error summary, so it's the first thing read.
 */
const registerError = document.getElementById('register-error');
if (registerError) {
    document.title = 'Error: ' + document.title;
    registerError.focus();
}
