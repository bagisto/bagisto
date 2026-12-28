let debounce = (func, wait) => {
    let timeout;

    return function (...args) {
        clearTimeout(timeout);

        timeout = setTimeout(() => func.apply(this, args), wait);
    };
};

export default {
    mounted(el, binding) {
        const handler = debounce(function (e) {
            e.target.value = e.target.value
                .toString()
                .toLowerCase()
                .normalize("NFKD")
                .replace(/[\u0300-\u036f]/g, "")
                .replace(/[^\p{L}\p{N}\s-]+/gu, "")
                .replace(/\s+/g, "-")
                .replace(/-+/g, "-")
                .replace(/^-|-$/g, "");
        }, 300);

        el.addEventListener("input", handler);
    },
};
