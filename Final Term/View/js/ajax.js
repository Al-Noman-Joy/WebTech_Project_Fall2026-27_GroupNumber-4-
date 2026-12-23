// The same PHP page handles ordinary form submission and live AJAX search.
let filters = document.getElementById("filters");
if (filters) {
    let timer;
    let request;
    let results = document.getElementById("results");
    let error = document.getElementById("search-error");

    function search() {
        let query = new URLSearchParams(new FormData(filters));
        let url = filters.action + "?" + query;
        request = new XMLHttpRequest();
        request.open("GET", url, true);
        request.responseType = "document";
        results.setAttribute("aria-busy", "true");

        request.onload = function () {
            results.removeAttribute("aria-busy");
            if (new URL(request.responseURL).pathname !== location.pathname) {
                location.replace(request.responseURL);
                return;
            }
            let next = request.response && request.response.getElementById("results");
            if (request.status !== 200 || !next) {
                error.textContent = "Unable to search. Check the filters or reload the page.";
                return;
            }
            results.replaceChildren(...next.childNodes);
            error.textContent = "";
            history.replaceState(null, "", url);
        };
        request.onerror = function () {
            results.removeAttribute("aria-busy");
            error.textContent = "The search could not connect. Please try again.";
        };
        request.send();
    }

    filters.oninput = function () {
        clearTimeout(timer);
        if (request) request.abort();
        timer = setTimeout(search, 250);
    };

    filters.onsubmit = function (event) {
        event.preventDefault();
        clearTimeout(timer);
        if (request) request.abort();
        search();
    };
}
