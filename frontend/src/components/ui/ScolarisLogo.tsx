import React from 'react';

interface ScolarisLogoProps {
  size?: 'sm' | 'md' | 'lg';
  theme?: 'light' | 'dark';
}

export const ScolarisLogo: React.FC<ScolarisLogoProps> = ({
  size = 'md',
  theme = 'light',
}) => {
  const boxSize = size === 'sm' ? 'w-8 h-8' : size === 'lg' ? 'w-12 h-12' : 'w-10 h-10';
  const svgSize = size === 'sm' ? 18 : size === 'lg' ? 26 : 22;

  return (
    <div
      className={`${boxSize} rounded-[10px] flex items-center justify-center flex-shrink-0 ${
        theme === 'dark'
          ? 'bg-white/10 border border-white/15'
          : 'bg-[#0f4c3a] border border-[#0b3b2d]'
      }`}
    >
      <svg
        width={svgSize}
        height={svgSize}
        viewBox="0 0 28 28"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
      >
        <path
          d="M14 4L24 9.2L14 14.4L4 9.2L14 4Z"
          stroke={theme === 'dark' ? '#fbbf24' : '#fbbf24'}
          strokeWidth="2"
          strokeLinejoin="round"
        />
        <path
          d="M7.5 11.8V18.2C7.5 19.8 10.4 22 14 22C17.6 22 20.5 19.8 20.5 18.2V11.8"
          stroke="#ffffff"
          strokeWidth="2"
          strokeLinecap="round"
          strokeLinejoin="round"
        />
        <path
          d="M23.5 10.5V17.5"
          stroke="#fbbf24"
          strokeWidth="2"
          strokeLinecap="round"
        />
      </svg>
    </div>
  );
};
