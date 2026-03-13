// Masonry Stagger Animation - адаптировано из React компонента
// Использует GSAP для анимации

class MasonryStagger {
    constructor(container, options = {}) {
        this.container = container;
        this.options = {
            ease: options.ease || 'power3.out',
            duration: options.duration || 0.6,
            stagger: options.stagger || 0.05,
            animateFrom: options.animateFrom || 'bottom',
            scaleOnHover: options.scaleOnHover !== undefined ? options.scaleOnHover : true,
            hoverScale: options.hoverScale || 0.95,
            blurToFocus: options.blurToFocus !== undefined ? options.blurToFocus : true,
            colorShiftOnHover: options.colorShiftOnHover || false,
            columns: options.columns || this.getColumns(),
            ...options
        };
        
        this.hasMounted = false;
        this.items = [];
        this.grid = [];
        
        this.init();
    }
    
    getColumns() {
        if (window.innerWidth >= 1500) return 5;
        if (window.innerWidth >= 1000) return 4;
        if (window.innerWidth >= 600) return 3;
        if (window.innerWidth >= 400) return 2;
        return 1;
    }
    
    init() {
        if (typeof gsap === 'undefined') {
            console.warn('GSAP is required for MasonryStagger animation');
            return;
        }
        
        // Получаем все элементы для анимации
        this.items = Array.from(this.container.querySelectorAll('[data-masonry-item]'));
        
        if (this.items.length === 0) {
            // Если нет элементов с data-masonry-item, используем все дочерние элементы
            this.items = Array.from(this.container.children);
        }
        
        this.calculateGrid();
        this.animate();
        
        // Обработка ресайза
        let resizeTimeout;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                this.options.columns = this.getColumns();
                this.calculateGrid();
                this.animate();
            }, 300);
        });
        
        // Обработка hover
        if (this.options.scaleOnHover) {
            this.items.forEach((item, index) => {
                item.addEventListener('mouseenter', () => this.handleMouseEnter(item, index));
                item.addEventListener('mouseleave', () => this.handleMouseLeave(item, index));
            });
        }
    }
    
    calculateGrid() {
        if (!this.container || this.items.length === 0) return;
        
        const containerWidth = this.container.offsetWidth || this.container.clientWidth;
        const columns = this.options.columns;
        const columnWidth = containerWidth / columns;
        const colHeights = new Array(columns).fill(0);
        
        this.grid = this.items.map((item, index) => {
            const col = colHeights.indexOf(Math.min(...colHeights));
            const x = columnWidth * col;
            const height = item.offsetHeight || 200;
            const y = colHeights[col];
            
            colHeights[col] += height;
            
            return {
                element: item,
                index: index,
                x: x,
                y: y,
                w: columnWidth,
                h: height
            };
        });
        
        // Устанавливаем высоту контейнера
        const maxHeight = Math.max(...colHeights);
        this.container.style.height = maxHeight + 'px';
        this.container.style.position = 'relative';
    }
    
    getInitialPosition(item) {
        const direction = this.options.animateFrom === 'random' 
            ? ['top', 'bottom', 'left', 'right'][Math.floor(Math.random() * 4)]
            : this.options.animateFrom;
        
        switch (direction) {
            case 'top':
                return { x: item.x, y: -200 };
            case 'bottom':
                return { x: item.x, y: window.innerHeight + 200 };
            case 'left':
                return { x: -200, y: item.y };
            case 'right':
                return { x: window.innerWidth + 200, y: item.y };
            case 'center':
                return {
                    x: (this.container.offsetWidth || 0) / 2 - item.w / 2,
                    y: (this.container.offsetHeight || 0) / 2 - item.h / 2
                };
            default:
                return { x: item.x, y: item.y + 100 };
        }
    }
    
    animate() {
        if (typeof gsap === 'undefined') return;
        
        this.grid.forEach((item, index) => {
            const animationProps = {
                x: item.x,
                y: item.y,
                width: item.w,
                height: item.h
            };
            
            if (!this.hasMounted) {
                const initialPos = this.getInitialPosition(item);
                const initialState = {
                    opacity: 0,
                    x: initialPos.x,
                    y: initialPos.y,
                    width: item.w,
                    height: item.h
                };
                
                if (this.options.blurToFocus) {
                    initialState.filter = 'blur(10px)';
                }
                
                gsap.fromTo(item.element, initialState, {
                    opacity: 1,
                    ...animationProps,
                    filter: this.options.blurToFocus ? 'blur(0px)' : 'none',
                    duration: 0.8,
                    ease: this.options.ease,
                    delay: index * this.options.stagger
                });
            } else {
                gsap.to(item.element, {
                    ...animationProps,
                    duration: this.options.duration,
                    ease: this.options.ease,
                    overwrite: 'auto'
                });
            }
            
            // Устанавливаем позицию absolute
            gsap.set(item.element, {
                position: 'absolute',
                top: 0,
                left: 0,
                willChange: 'transform, width, height, opacity'
            });
        });
        
        this.hasMounted = true;
    }
    
    handleMouseEnter(element, index) {
        if (this.options.scaleOnHover) {
            gsap.to(element, {
                scale: this.options.hoverScale,
                duration: 0.3,
                ease: 'power2.out'
            });
        }
    }
    
    handleMouseLeave(element, index) {
        if (this.options.scaleOnHover) {
            gsap.to(element, {
                scale: 1,
                duration: 0.3,
                ease: 'power2.out'
            });
        }
    }
}

// Инициализация для всех элементов с классом masonry-stagger
document.addEventListener('DOMContentLoaded', function() {
    const containers = document.querySelectorAll('.masonry-stagger');
    containers.forEach(container => {
        new MasonryStagger(container, {
            ease: 'power3.out',
            duration: 0.6,
            stagger: 0.05,
            animateFrom: 'bottom',
            scaleOnHover: true,
            hoverScale: 0.95,
            blurToFocus: true
        });
    });
});

