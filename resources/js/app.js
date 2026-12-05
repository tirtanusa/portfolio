import {
    Award,
    ChevronLeft,
    ChevronRight,
    Cpu,
    Crown,
    ExternalLink,
    FileDown,
    Flame,
    Folder,
    GitBranch,
    Github,
    Globe,
    GraduationCap,
    History,
    House,
    Linkedin,
    Mail,
    MapPin,
    Menu,
    Phone,
    Trophy,
    X,
    createIcons,
} from 'lucide';

const lucideIcons = {
    Award,
    ChevronLeft,
    ChevronRight,
    Cpu,
    Crown,
    ExternalLink,
    FileDown,
    Flame,
    Folder,
    GitBranch,
    Github,
    Globe,
    GraduationCap,
    History,
    House,
    Linkedin,
    Mail,
    MapPin,
    Menu,
    Phone,
    Trophy,
    X,
};

function renderIcons() {
    createIcons({ icons: lucideIcons });
}

function initTypewriter() {
    const element = document.getElementById('header');
    if (!element) {
        return;
    }

    const speed = 20;
    const words = window.__portfolioWords ?? [
        'Tirtanusa',
        'a Full Stack Dev',
        'an AI/NLP Dev',
        'an Engineer',
    ];

    let wordIndex = 0;
    let charIndex = 0;

    function typeWriter() {
        if (charIndex < words[wordIndex].length) {
            element.innerHTML += words[wordIndex].charAt(charIndex);
            charIndex++;
            setTimeout(typeWriter, speed);
        } else {
            setTimeout(eraseText, 2500);
        }
    }

    function eraseText() {
        if (charIndex > 0) {
            element.innerHTML = words[wordIndex].substring(0, charIndex - 1);
            charIndex--;
            setTimeout(eraseText, 40);
        } else {
            wordIndex++;
            if (wordIndex >= words.length) {
                wordIndex = 0;
            }
            setTimeout(typeWriter, 200);
        }
    }

    typeWriter();
}

function rotateChange(isOpen) {
    const menuIcon = document.getElementById('burger-icon-menu');
    const closeIcon = document.getElementById('burger-icon-close');
    if (!menuIcon || !closeIcon) {
        return;
    }

    menuIcon.classList.toggle('opacity-0', isOpen);
    menuIcon.classList.toggle('rotate-90', isOpen);
    menuIcon.classList.toggle('scale-75', isOpen);
    menuIcon.classList.toggle('opacity-100', !isOpen);
    menuIcon.classList.toggle('rotate-0', !isOpen);
    menuIcon.classList.toggle('scale-100', !isOpen);

    closeIcon.classList.toggle('opacity-100', isOpen);
    closeIcon.classList.toggle('rotate-0', isOpen);
    closeIcon.classList.toggle('scale-100', isOpen);
    closeIcon.classList.toggle('opacity-0', !isOpen);
    closeIcon.classList.toggle('-rotate-90', !isOpen);
    closeIcon.classList.toggle('scale-75', !isOpen);
}

function showMenu() {
    const downCv = document.getElementById('downCV');
    const menu = document.getElementById('menu');
    const toggleBtn = document.getElementById('more');
    if (!downCv || !menu) {
        return;
    }

    const willOpen = menu.classList.contains('opacity-0');

    downCv.classList.toggle('opacity-0', willOpen);
    downCv.classList.toggle('-translate-x-3', willOpen);
    downCv.classList.toggle('scale-95', willOpen);
    downCv.classList.toggle('pointer-events-none', willOpen);
    downCv.classList.toggle('opacity-100', !willOpen);
    downCv.classList.toggle('translate-x-0', !willOpen);
    downCv.classList.toggle('scale-100', !willOpen);

    menu.classList.toggle('opacity-100', willOpen);
    menu.classList.toggle('translate-x-0', willOpen);
    menu.classList.toggle('scale-100', willOpen);
    menu.classList.toggle('opacity-0', !willOpen);
    menu.classList.toggle('translate-x-3', !willOpen);
    menu.classList.toggle('scale-95', !willOpen);
    menu.classList.toggle('pointer-events-none', !willOpen);
    menu.setAttribute('aria-hidden', String(!willOpen));

    if (toggleBtn) {
        toggleBtn.setAttribute('aria-expanded', String(willOpen));
    }

    rotateChange(willOpen);
}

function scrollToSection(id) {
    const target = document.getElementById(id);
    if (target) {
        target.scrollIntoView({
            behavior: 'smooth',
        });
    }
}

function updateProjectSliderButtons() {
    const slider = document.getElementById('projects-slider');
    const prevBtn = document.getElementById('projects-prev');
    const nextBtn = document.getElementById('projects-next');
    if (!slider || !prevBtn || !nextBtn) {
        return;
    }

    const atStart = slider.scrollLeft <= 2;
    const atEnd = slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 2;

    prevBtn.disabled = atStart;
    nextBtn.disabled = atEnd;
    prevBtn.classList.toggle('opacity-40', atStart);
    prevBtn.classList.toggle('cursor-not-allowed', atStart);
    nextBtn.classList.toggle('opacity-40', atEnd);
    nextBtn.classList.toggle('cursor-not-allowed', atEnd);
}

function scrollProjects(direction) {
    const slider = document.getElementById('projects-slider');
    if (!slider) {
        return;
    }

    const firstCard = slider.querySelector('[data-project-card]');
    const step = firstCard ? firstCard.getBoundingClientRect().width + 20 : 300;

    slider.scrollBy({
        left: direction * step,
        behavior: 'smooth',
    });
}

function initProjectsSlider() {
    const slider = document.getElementById('projects-slider');
    if (!slider) {
        return;
    }

    slider.addEventListener('scroll', updateProjectSliderButtons, { passive: true });
    window.addEventListener('resize', updateProjectSliderButtons);
    updateProjectSliderButtons();
}

function switchStatsTab(tab) {
    const buttons = document.querySelectorAll('[data-stats-tab]');
    const panels = document.querySelectorAll('[data-stats-panel]');

    buttons.forEach((btn) => {
        const isActive = btn.getAttribute('data-stats-tab') === tab;
        btn.setAttribute('aria-selected', String(isActive));
        btn.classList.toggle('bg-accents', isActive);
        btn.classList.toggle('text-black', isActive);
        btn.classList.toggle('text-gray-300', !isActive);
        btn.classList.toggle('hover:text-white', !isActive);
    });

    panels.forEach((panel) => {
        const isActive = panel.getAttribute('data-stats-panel') === tab;
        panel.classList.toggle('hidden', !isActive);
        panel.classList.toggle('flex', isActive);
    });
}

window.showMenu = showMenu;
window.scrollToSection = scrollToSection;
window.scrollProjects = scrollProjects;
window.switchStatsTab = switchStatsTab;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        renderIcons();
        initTypewriter();
        initProjectsSlider();
    });
} else {
    renderIcons();
    initTypewriter();
    initProjectsSlider();
}
