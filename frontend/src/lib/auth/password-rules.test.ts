// Task REG: /invite (browser), the reset routes (server) and invite-user (Edge Function copy in
// backend/supabase/functions/_shared/password-rules.ts) must accept and refuse exactly the same passwords.
import { describe, expect, it } from 'vitest';
import * as web from './password-rules';
import * as edge from '../../../../backend/supabase/functions/_shared/password-rules';

const PASSWORDS = [
  '', 'short1!', 'Abcdefg1', 'Abcdefg!', '12345678!', 'Abcdef1!', 'Good#2026pass', 'a'.repeat(250) + '1!', 'a'.repeat(254) + '1!',
  'ünïcødé#2026', 'spaces in 1 pass!',
];
const PEOPLE: Array<[string, string]> = [
  ['Jane Tester', 'jane.tester@example.test'], ['Al', 'al@ex.co'], ['', ''], ['  Mixed Case ', ' MIXED@Example.TEST '],
];

describe('password rules: web and Edge Function copies agree', () => {
  it('isStrongPassword', () => {
    for (const password of PASSWORDS) expect(edge.isStrongPassword(password), password).toBe(web.isStrongPassword(password));
  });

  it('passwordContainsPersonalInfo', () => {
    const candidates = [...PASSWORDS, 'JANE TESTER#2026x', 'Pw#9jane.tester', 'X#1JANE.TESTER@EXAMPLE.TEST', 'Al#2026pass', 'mixed case#1', 'Mixed#1'];
    for (const [name, email] of PEOPLE) {
      for (const password of candidates) {
        expect(edge.passwordContainsPersonalInfo(password, name, email), `${password} / ${name} / ${email}`)
          .toBe(web.passwordContainsPersonalInfo(password, name, email));
      }
    }
  });

  it('messages', () => {
    expect(edge.PASSWORD_RULES_MESSAGE).toBe(web.PASSWORD_RULES_MESSAGE);
    expect(edge.PERSONAL_INFO_MESSAGE).toBe(web.PERSONAL_INFO_MESSAGE);
  });

  it('rules: 8–255 characters, letters, numbers and symbols; name and email refused', () => {
    expect(web.isStrongPassword('Good#2026pass')).toBe(true);
    expect(web.isStrongPassword('Abcdefg1')).toBe(false);
    expect(web.isStrongPassword('a'.repeat(254) + '1!')).toBe(false);
    expect(web.passwordContainsPersonalInfo('JANE TESTER#2026x', 'Jane Tester', 'x@y.z')).toBe(true);
    expect(web.passwordContainsPersonalInfo('Al#2026pass', 'Al', 'al@ex.co')).toBe(false);
  });
});
