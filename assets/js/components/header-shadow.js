export function headerShadow() {
    return {
        hasShadow: false,
        init() {
            window.addEventListener('scroll', () => {
                this.hasShadow = window.scrollY > 30;
            });
        }
    };
}
