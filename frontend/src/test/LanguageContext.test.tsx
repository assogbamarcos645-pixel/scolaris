import React from 'react';
import { describe, it, expect, beforeEach } from 'vitest';
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import { LanguageProvider, useLanguage } from '../context/LanguageContext';

const DemoTraduction: React.FC = () => {
  const { setMode } = useLanguage();
  return (
    <div>
      <div data-no-translate="true">
        <button type="button" onClick={() => setMode('fr')}>FR</button>
        <button type="button" onClick={() => setMode('en')}>EN</button>
        <button type="button" onClick={() => setMode('fon')}>FON</button>
      </div>
      <h1>Toute la vie de votre établissement,</h1>
      <p>Conçu spécialement pour le Bénin</p>
      <button type="button">Demander une démonstration</button>
    </div>
  );
};

describe('LanguageContext — bascule instantanée FR / EN / FON sans actualiser', () => {
  beforeEach(() => {
    window.localStorage.clear();
    window.localStorage.setItem('scolaris_lang', 'fr');
  });

  it('bascule FR -> EN -> FON -> FR sans jamais perdre le texte source français', async () => {
    render(
      <LanguageProvider>
        <DemoTraduction />
      </LanguageProvider>
    );

    expect(screen.getByText('Conçu spécialement pour le Bénin')).toBeInTheDocument();

    // Bascule vers EN
    fireEvent.click(screen.getByRole('button', { name: 'EN' }));
    await waitFor(() => {
      expect(screen.getByText('Built specifically for Benin')).toBeInTheDocument();
      expect(screen.getByText('Request a demo')).toBeInTheDocument();
    });

    // Bascule directe EN -> FON (sans recharger la page)
    fireEvent.click(screen.getByRole('button', { name: 'FON' }));
    await waitFor(() => {
      expect(screen.getByText('È bló tàjì nú Benɛ́')).toBeInTheDocument();
    });

    // Retour FON -> FR (doit restaurer exactement le français original)
    fireEvent.click(screen.getByRole('button', { name: 'FR' }));
    await waitFor(() => {
      expect(screen.getByText('Conçu spécialement pour le Bénin')).toBeInTheDocument();
      expect(screen.getByText('Demander une démonstration')).toBeInTheDocument();
    });
  });
});
