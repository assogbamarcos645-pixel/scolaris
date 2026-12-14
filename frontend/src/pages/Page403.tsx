import React from 'react';
import { Link } from 'react-router-dom';
import { ShieldAlert, ArrowLeft } from 'lucide-react';
import { Button } from '../components/ui/Button';

export const Page403: React.FC = () => {
  return (
    <div className="min-h-[70vh] bg-[#faf6f3] flex flex-col items-center justify-center p-4 text-center">
      <div className="w-16 h-16 rounded-2xl bg-[#fff1eb] border border-[#ffd4c2] text-[#FF6624] flex items-center justify-center mb-4">
        <ShieldAlert className="w-8 h-8" />
      </div>
      <h1 className="font-display text-3xl font-extrabold text-[#2329A8] tracking-tight">
        403 - Accès non autorisé
      </h1>
      <p className="mt-2 text-sm text-[#5a607a] max-w-md">
        Vous ne possédez pas les autorisations nécessaires pour accéder à cette section.
      </p>
      <div className="mt-6">
        <Link to="/">
          <Button variant="primary" size="md">
            <ArrowLeft className="w-4 h-4" />
            Retourner à l&apos;accueil
          </Button>
        </Link>
      </div>
    </div>
  );
};
