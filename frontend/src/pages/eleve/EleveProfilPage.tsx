import React from 'react';
import { useQuery } from '@tanstack/react-query';
import { User as UserIcon, GraduationCap, School, Calendar, MapPin } from 'lucide-react';
import { eleveService } from '../../services/eleveService';
import { useAuth } from '../../context/AuthContext';
import { Card } from '../../components/ui/Card';
import { Spinner } from '../../components/ui/Spinner';
import { formatDate } from '../../utils/formatters';

export const EleveProfilPage: React.FC = () => {
  const { user, etablissement } = useAuth();
  const { data, isLoading } = useQuery({
    queryKey: ['dashboard-eleve'],
    queryFn: () => eleveService.getDashboard(),
  });

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner size="lg" label="Chargement de vos informations..." />
      </div>
    );
  }

  const eleve = data?.data?.eleve;
  if (!eleve) return null;

  return (
    <div className="space-y-6 max-w-3xl">
      <div>
        <h2 className="font-display text-xl font-bold text-[#2329A8]">Mon Profil Scolaire</h2>
        <p className="text-xs text-[#5a607a] mt-1">
          Vos informations administratives et scolaires officielles. En cas d&apos;erreur, contactez le secrétariat.
        </p>
      </div>

      <Card>
        <div className="flex flex-col sm:flex-row items-start sm:items-center gap-5 pb-6 border-b border-[#ece3dd]">
          <div className="w-20 h-20 rounded-2xl overflow-hidden bg-[#eef2ff] border border-[#e5d8d0] flex items-center justify-center flex-shrink-0">
            {eleve.photo_url ? (
              <img src={eleve.photo_url} alt={eleve.nom} className="w-full h-full object-cover" />
            ) : (
              <UserIcon className="w-8 h-8 text-[#2329A8]" />
            )}
          </div>
          <div className="space-y-1">
            <h3 className="font-display text-lg font-extrabold text-[#181b2e]">
              {eleve.prenoms} {eleve.nom}
            </h3>
            <p className="text-xs font-mono font-bold text-[#2329A8]">
              Matricule : {eleve.matricule}
            </p>
            <p className="text-xs text-[#5a607a]">{user?.email}</p>
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-6 text-xs">
          <div className="p-3.5 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-1">
            <p className="text-[#5a607a] flex items-center gap-1.5">
              <GraduationCap className="w-3.5 h-3.5 text-[#355CF5]" /> Classe actuelle
            </p>
            <p className="font-bold text-[#181b2e]">
              {eleve.classe ? `${eleve.classe.libelle}${eleve.classe.serie ? ` (Série ${eleve.classe.serie})` : ''}` : 'Non inscrit'}
            </p>
          </div>

          <div className="p-3.5 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-1">
            <p className="text-[#5a607a] flex items-center gap-1.5">
              <School className="w-3.5 h-3.5 text-[#FF6624]" /> Établissement
            </p>
            <p className="font-bold text-[#181b2e]">{etablissement?.nom || '—'}</p>
          </div>

          <div className="p-3.5 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-1">
            <p className="text-[#5a607a] flex items-center gap-1.5">
              <Calendar className="w-3.5 h-3.5 text-[#EE9B29]" /> Date &amp; lieu de naissance
            </p>
            <p className="font-bold text-[#181b2e]">
              {eleve.date_naissance ? formatDate(eleve.date_naissance) : '—'}
              {eleve.lieu_naissance ? ` à ${eleve.lieu_naissance}` : ''}
            </p>
          </div>

          <div className="p-3.5 rounded-xl bg-[#faf6f3] border border-[#e5d8d0] space-y-1">
            <p className="text-[#5a607a] flex items-center gap-1.5">
              <MapPin className="w-3.5 h-3.5 text-[#2329A8]" /> Adresse
            </p>
            <p className="font-bold text-[#181b2e]">{eleve.adresse || 'Non renseignée'}</p>
          </div>
        </div>
      </Card>
    </div>
  );
};
