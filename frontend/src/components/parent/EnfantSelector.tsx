import React from 'react';
import { EnfantSummary } from '../../services/parentService';
import { User, ChevronDown } from 'lucide-react';

interface EnfantSelectorProps {
  enfants: EnfantSummary[];
  selectedEnfantId: number | null;
  onSelectEnfant: (enfantId: number) => void;
}

export const EnfantSelector: React.FC<EnfantSelectorProps> = ({
  enfants,
  selectedEnfantId,
  onSelectEnfant,
}) => {
  if (enfants.length <= 1) {
    const unique = enfants[0];
    if (!unique) return null;
    return (
      <div className="bg-white border border-slate-200/80 rounded-xl p-3 flex items-center justify-between shadow-sm">
        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-full bg-primary-50 text-primary-700 flex items-center justify-center font-bold text-sm">
            {unique.prenoms?.[0] || 'E'}
          </div>
          <div>
            <h3 className="text-sm font-bold text-slate-900">
              {unique.prenoms} {unique.nom}
            </h3>
            <p className="text-xs text-slate-500">
              {unique.classe?.libelle || 'Classe non assignée'} · Matricule : <span className="font-mono text-slate-700">{unique.matricule}</span>
            </p>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="bg-white border border-slate-200/80 rounded-xl p-3 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div className="flex items-center gap-2">
        <User className="w-4 h-4 text-primary-600" />
        <span className="text-xs font-semibold text-slate-700 uppercase tracking-wider">
          Enfant suivi :
        </span>
      </div>

      <div className="flex items-center gap-2 flex-wrap">
        {enfants.map((enf) => {
          const isSelected = enf.eleve_id === selectedEnfantId;
          return (
            <button
              key={enf.eleve_id}
              type="button"
              onClick={() => onSelectEnfant(enf.eleve_id)}
              className={`px-3 py-1.5 text-xs font-semibold rounded-lg transition-all flex items-center gap-2 ${
                isSelected
                  ? 'bg-primary-600 text-white shadow-sm ring-2 ring-primary-300'
                  : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200'
              }`}
            >
              <span className={`w-2 h-2 rounded-full ${isSelected ? 'bg-white' : 'bg-primary-500'}`} />
              {enf.prenoms} {enf.nom}
              <span className={`text-[10px] ml-1 opacity-80 ${isSelected ? 'text-white' : 'text-slate-500'}`}>
                ({enf.classe?.libelle || 'Sans classe'})
              </span>
            </button>
          );
        })}
      </div>
    </div>
  );
};
