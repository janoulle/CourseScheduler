// Fabric's standard ES class API preserves the schedule's custom rectangle.
class LabeledRect extends fabric.Rect {
    static type = 'sectionRectangle';
    constructor(options = {}) {
        super({ originX: 'left', originY: 'top', ...options, rx: 10, ry: 10 });
        this.set('coursePrefix', options.coursePrefix || '');
        this.set('courseNumber', options.courseNumber || '');
        this.set('callNumber', options.callNumber || '');
    }
    toObject(propertiesToInclude = []) {
        return {
            ...super.toObject(propertiesToInclude),
            callNumber: this.get('callNumber'),
            coursePrefix: this.get('coursePrefix'),
            courseNumber: this.get('courseNumber')
        };
    }
    _render(ctx) {
        super._render(ctx);
        ctx.font = '20px Helvetica';
        ctx.fillStyle = '#fff';
        ctx.fillText(this.coursePrefix + ' ' + this.courseNumber, -this.width / 2 + 10, -this.height / 2 + 20);
        ctx.fillText(this.callNumber, -this.width / 2 + 40, -this.height / 2 + 40);
    }
}
fabric.classRegistry.setClass(LabeledRect);
