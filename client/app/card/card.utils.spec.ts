import {formatCardLabel} from './card.utils';

describe('formatCardLabel', () => {
    it('should display the plain title and ID when called as a callback', () => {
        const cards = [{id: '42', name: '<em>Image</em> &amp; dessin', plainName: 'Image & dessin'}, null];

        expect(cards.map(formatCardLabel)).toEqual(['Image & dessin (42)', '']);
    });

    it('should return an empty label for text typed in the card selector', () => {
        expect(formatCardLabel('dessin')).toBe('');
    });
});
