import React, { ButtonHTMLAttributes } from 'react';
import { cn } from '../../utils/cn';
import { Spinner } from './Spinner';

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'primary' | 'secondary' | 'outline' | 'danger' | 'ghost';
  size?: 'sm' | 'md' | 'lg';
  isLoading?: boolean;
}

export const Button: React.FC<ButtonProps> = ({
  children,
  className,
  variant = 'primary',
  size = 'md',
  isLoading = false,
  disabled,
  ...props
}) => {
  const baseStyles =
    'inline-flex items-center justify-center rounded-[10px] transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-[#a3b5c9] focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed select-none';

  const variantStyles = {
    primary: 'bg-[#1b3a5c] text-white font-semibold hover:bg-[#173351]',
    secondary: 'bg-[#eef2f6] text-[#1b3a5c] font-medium hover:bg-[#dce5ef]',
    outline: 'border border-[#cbd5e1] bg-white text-[#1f2937] font-medium hover:border-[#94a3b8] hover:bg-[#f8fafc]',
    danger: 'bg-[#c22a20] text-white font-semibold hover:bg-[#a6221a]',
    ghost: 'bg-transparent text-[#4b5563] font-medium hover:bg-[#eef2f6] hover:text-[#1b3a5c]',
  };

  const sizeStyles = {
    sm: 'text-xs px-3 py-1.5 min-h-[34px] gap-1.5',
    md: 'text-sm px-4 py-2 min-h-[40px] gap-2',
    lg: 'text-sm px-5 py-2.5 min-h-[44px] gap-2',
  };

  return (
    <button
      className={cn(baseStyles, variantStyles[variant], sizeStyles[size], className)}
      disabled={disabled || isLoading}
      {...props}
    >
      {isLoading && <Spinner size="sm" className="border-t-current" />}
      {children}
    </button>
  );
};
