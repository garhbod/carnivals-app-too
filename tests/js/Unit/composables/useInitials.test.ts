import { getInitials } from '@/composables/useInitials';

describe('getInitials', () => {
    it('returns empty string for undefined', () => {
        expect(getInitials()).toBe('');
    });

    it('returns empty string for empty string', () => {
        expect(getInitials('')).toBe('');
    });

    it('returns first letter for single name', () => {
        expect(getInitials('John')).toBe('J');
    });

    it('returns first and last initials for full name', () => {
        expect(getInitials('John Doe')).toBe('JD');
    });

    it('handles names with extra whitespace', () => {
        expect(getInitials('  John  Doe  ')).toBe('JD');
    });

    it('returns single initial for three-part name', () => {
        expect(getInitials('John Michael Doe')).toBe('JD');
    });
});
