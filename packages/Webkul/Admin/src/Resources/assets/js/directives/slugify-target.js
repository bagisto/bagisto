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
            binding.arg = binding.arg.replace(
                /([a-z]{2})_([a-z]{2})\[(.*?)\]/g,
                function (match, p1, p2, p3) {
                    return `${p1}_${p2.toUpperCase()}[${p3}]`;
                }
            );

            const target = document.getElementById(binding.arg);
            if (!target) return;

            target.value = e.target.value
                .toString()
                .toLowerCase()
                .normalize("NFKD")
                .replace(/[\u0300-\u036f]/g, "")
                .replace(/[^\p{L}\p{N}\s-]+/gu, "")
                .replace(/\s+/g, "-")
                .replace(/-+/g, "-")
                .replace(/^-|-$/g, "");

            if (binding.value) {
                binding.value(
                    {
                        [binding.arg]: target.value,
                    },
                    false
                );
            }
        }, 300);

        el.addEventListener("input", handler);
    },
};
