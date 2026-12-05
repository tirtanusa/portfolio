<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link
    href="https://fonts.googleapis.com/css2?family=Monda:wght@400..700&family=Ubuntu+Mono:ital,wght@0,400;0,700;1,400;1,700&display=swap"
    rel="stylesheet" />
  <title>{{ $profile['name'] }} - Portfolio</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-primary min-h-screen px-4 py-5 sm:px-6 sm:py-8 lg:px-10 xl:px-14 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-8 lg:gap-12">
  <div
    class="lg:sticky lg:self-start lg:top-8 relative w-full lg:w-[420px] xl:w-[480px] 2xl:w-[520px] shrink-0 bg-primary flex flex-col justify-between rounded-3xl sm:rounded-4xl p-4 sm:p-6 min-h-[540px] sm:min-h-[600px] lg:h-[calc(100dvh-4rem)] lg:min-h-[660px] border-secondary border-6 sm:border-8 overflow-hidden">
    <!-- Socials -->
    <div class="flex flex-col gap-2.5 sm:gap-3.5 items-end relative z-20">
      @foreach ($socials as $social)
        <a href="{{ $social['url'] }}"
          @if (! str_starts_with($social['url'], 'mailto:')) target="_blank" rel="noopener noreferrer" @endif
          aria-label="{{ $social['label'] }}"
          title="{{ $social['label'] }}"
          class="social-badge">
          <i data-lucide="{{ $social['icon'] }}" color="white" class="w-4.5 h-4.5 sm:w-5 sm:h-5"></i>
        </a>
      @endforeach
    </div>
    <!-- Socials -->

    <!-- Available work -->
    <div class="relative z-20 my-auto">
      <div class="flex flex-col bg-secondary w-fit items-center p-1 rounded-br-xl rounded-tr-xl gap-2 -ml-4 sm:-ml-6">
        <p class="text-white [writing-mode:vertical-lr] left-0 pt-2 text-xs sm:text-sm">
          {{ $profile['availability'] }}
        </p>
        <div class="rounded-full bg-green-400 w-2 h-2 mb-2">
          <div class="rounded-full bg-green-400 w-2 h-2 mb-2 animate-ping"></div>
        </div>
      </div>
    </div>

    <!-- Hero Photo -->
    <div class="pointer-events-none absolute inset-x-0 bottom-32 sm:bottom-40 lg:bottom-44 xl:bottom-48 flex justify-center z-10 px-6">
      <img id="tilt-photo" src="{{ asset($profile['heroImage']) }}" alt="{{ $profile['name'] }}" class="w-56 sm:w-72 lg:w-84 xl:w-96 max-w-full h-auto object-contain rounded-2xl shadow-lg" />
    </div>

    <!-- Hero -->
    <div class="bottom-0 relative z-20 pt-2">
      <h1 class="text-[clamp(1.25rem,5.5vw,2.125rem)] leading-tight font-bold text-white mb-4 sm:mb-5 min-h-[2.5rem]">
        Hi, I'm <span id="header"></span>
      </h1>
      <div class="border border-secondary w-3/4 mx-auto"></div>
      <div class="flex mt-4 sm:mt-5 items-center justify-between gap-2 sm:gap-3">
        <div class="grid items-center flex-1 min-w-0">
          <a href="{{ asset($profile['cvFile']) }}" download="{{ $profile['cvDownloadName'] }}"
            class="col-start-1 row-start-1 justify-self-start w-fit group flex items-center bg-accents px-3 sm:px-4 py-2 rounded-full gap-2 hover:border-white border-2 border-transparent transition-all duration-300 ease-out opacity-100 translate-x-0 scale-100"
            id="downCV">
            <i data-lucide="file-down" color="black" class="w-4.5 h-4.5 group-hover:text-white"></i>
            <p class="text-black text-sm font-semibold group-hover:text-white">Download CV</p>
          </a>

          <div
            class="col-start-1 row-start-1 w-full sm:w-fit bg-secondary flex items-center justify-around sm:justify-center rounded-full gap-1 sm:gap-4 px-2.5 sm:px-4 py-1.5 sm:py-2 transition-all duration-300 ease-out opacity-0 translate-x-3 scale-95 pointer-events-none"
            id="menu"
            aria-hidden="true">
            <label class="cursor-pointer p-1 flex items-center justify-center" title="Home">
              <input type="radio" name="menu" class="peer hidden" checked onclick="scrollToSection('home')" />
              <i data-lucide="house" class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>

            <label class="cursor-pointer p-1 flex items-center justify-center" title="Experience">
              <input type="radio" name="menu" class="peer hidden" onclick="scrollToSection('experience')" />
              <i data-lucide="history" class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>

            <label class="cursor-pointer p-1 flex items-center justify-center" title="Skills">
              <input type="radio" name="menu" class="peer hidden" onclick="scrollToSection('skills')" />
              <i data-lucide="cpu" class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>

            <label class="cursor-pointer p-1 flex items-center justify-center" title="Projects">
              <input type="radio" name="menu" class="peer hidden" onclick="scrollToSection('projects')" />
              <i data-lucide="folder" class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>

            <label class="cursor-pointer p-1 flex items-center justify-center" title="Education">
              <input type="radio" name="menu" class="peer hidden" onclick="scrollToSection('education')" />
              <i data-lucide="graduation-cap"
                class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>

            <label class="cursor-pointer p-1 flex items-center justify-center" title="Training & Certification">
              <input type="radio" name="menu" class="peer hidden" onclick="scrollToSection('training')" />
              <i data-lucide="award" class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>

            <label class="cursor-pointer p-1 flex items-center justify-center" title="GitHub & Chess Stats">
              <input type="radio" name="menu" class="peer hidden" onclick="scrollToSection('activity-stats')" />
              <i data-lucide="flame" class="w-5 h-5 text-gray-500 peer-checked:text-accents hover:text-accents transition">
              </i>
            </label>
          </div>
        </div>

        <button
          type="button"
          aria-label="Toggle navigation menu"
          aria-expanded="false"
          class="bg-accents flex items-center justify-center p-2.5 sm:px-3 sm:py-2 rounded-full group hover:border-white border-2 border-transparent transition-all duration-300 shrink-0 cursor-pointer"
          id="more" onclick="showMenu()">
          <span class="relative w-4.5 h-4.5 flex items-center justify-center">
            <i data-lucide="menu" color="black" id="burger-icon-menu"
              class="w-4.5 h-4.5 absolute inset-0 group-hover:text-white transition-all duration-300 opacity-100 rotate-0 scale-100"></i>
            <i data-lucide="x" color="black" id="burger-icon-close"
              class="w-4.5 h-4.5 absolute inset-0 group-hover:text-white transition-all duration-300 opacity-0 -rotate-90 scale-75"></i>
          </span>
        </button>
      </div>
    </div>
    <!-- Hero -->
  </div>

  <div class="w-full min-w-0 lg:flex-1 lg:max-w-3xl mx-auto pb-8">
    <div class="grid grid-cols-[auto_1fr] items-center px-1 sm:px-3 py-1 rounded-xl my-2 lg:my-0 scroll-mt-6" id="home">
      <div class="row-span-2 mr-3">
        @if (file_exists(public_path($profile['avatarImage'])))
          <img src="{{ asset($profile['avatarImage']) }}" alt="{{ $profile['name'] }}" class="w-11 h-11 rounded-full object-cover" />
        @else
          <div class="w-11 h-11 rounded-full bg-secondary border border-accents/40 flex items-center justify-center text-accents font-headerFont font-bold text-sm">
            {{ $profile['initials'] }}
          </div>
        @endif
      </div>

      <h1 class="text-white leading-snug">{{ $profile['name'] }}</h1>
      <p class="text-accents font-medium">{{ $profile['title'] }}</p>
    </div>

    <!-- Contact Metadata -->
    <div class="flex flex-wrap gap-x-4 gap-y-2 mx-1 sm:mx-3 mt-3 text-gray-300">
      <span class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-contentFont">
        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-accents shrink-0"></i>
        {{ $profile['location'] }} ({{ $profile['workPreference'] }})
      </span>
      <a href="mailto:{{ $profile['email'] }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-contentFont hover:text-accents transition-colors">
        <i data-lucide="mail" class="w-3.5 h-3.5 text-accents shrink-0"></i>
        {{ $profile['email'] }}
      </a>
      <a href="tel:{{ preg_replace('/[^+\d]/', '', $profile['phone']) }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-contentFont hover:text-accents transition-colors">
        <i data-lucide="phone" class="w-3.5 h-3.5 text-accents shrink-0"></i>
        {{ $profile['phone'] }}
      </a>
      <a href="{{ $profile['website'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-contentFont hover:text-accents transition-colors">
        <i data-lucide="globe" class="w-3.5 h-3.5 text-accents shrink-0"></i>
        {{ $profile['websiteLabel'] }}
      </a>
    </div>

    <p class="text-white mx-1 sm:mx-3 my-4 leading-relaxed">
      {{ $profile['bio'] }}
    </p>

    <!-- Experience -->
    <div class="flex nav-badge gap-2 scroll-mt-6" id="experience">
      <i data-lucide="history" class="w-4 h-4"></i>
      <p>Experience</p>
    </div>

    @foreach ($experiences as $experience)
      <div class="relative flex">
        <div class="absolute bg-accents w-3 h-3 rounded-full left-0 -translate-x-[4.5px] mt-6"></div>
        <div @class([
            'border-l-3 border-accents pl-4 sm:pl-5 w-full',
            'pb-6 sm:pb-8' => ! $loop->last,
            'pb-2' => $loop->last,
        ])>
          <div class="border border-secondary rounded-md p-4 md:px-5 md:py-4">
            <div class="flex flex-col sm:flex-row sm:justify-between gap-2">
              <div>
                <h3 class="text-white">{{ $experience['role'] }}</h3>
                <p class="text-gray-300 sm:text-white">{{ '@' }} {{ $experience['company'] }}</p>
              </div>
              <div class="text-left sm:text-right shrink-0">
                <p class="text-accents sm:text-white font-headerFont font-bold text-sm sm:text-lg lg:text-xl">{{ $experience['period'] }}</p>
                <p class="text-gray-400 text-xs">{{ $experience['location'] }}</p>
              </div>
            </div>
            <div class="border-t-2 border-secondary mx-auto my-3 md:my-4"></div>
            <div class="flex flex-col gap-2.5">
              @foreach ($experience['highlights'] as $highlight)
                <p class="text-white leading-relaxed">
                  • {{ $highlight }}
                </p>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    @endforeach

    <!-- Skills -->
    <div class="flex nav-badge gap-2 scroll-mt-6" id="skills">
      <i data-lucide="cpu" class="w-4 h-4"></i>
      <p>Skills</p>
    </div>

    <div class="my-4 sm:my-5 grid grid-cols-1 sm:grid-cols-2 gap-3">
      @foreach ($skillCategories as $category)
        <div class="border border-secondary py-3 px-4 rounded-md">
          <p class="text-white font-bold text-base sm:text-lg pb-3 font-headerFont">{{ $category['title'] }}</p>
          <div class="flex flex-wrap gap-2">
            @foreach ($category['items'] as $skill)
              <div class="skill-badge">{{ $skill }}</div>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>

    <!-- Projects -->
    <div class="flex items-center justify-between gap-3 scroll-mt-6" id="projects">
      <div class="flex nav-badge gap-2">
        <i data-lucide="folder" class="w-4 h-4"></i>
        <p>Projects</p>
      </div>

      <div class="flex items-center gap-2">
        <button
          type="button"
          id="projects-prev"
          onclick="scrollProjects(-1)"
          aria-label="Previous project"
          class="bg-secondary text-white hover:text-accents border border-secondary hover:border-accents rounded-full p-2 transition-colors duration-200 cursor-pointer">
          <i data-lucide="chevron-left" class="w-4 h-4"></i>
        </button>
        <button
          type="button"
          id="projects-next"
          onclick="scrollProjects(1)"
          aria-label="Next project"
          class="bg-secondary text-white hover:text-accents border border-secondary hover:border-accents rounded-full p-2 transition-colors duration-200 cursor-pointer">
          <i data-lucide="chevron-right" class="w-4 h-4"></i>
        </button>
      </div>
    </div>

    <div id="projects-slider" class="my-4 sm:my-5 flex gap-4 sm:gap-5 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-3 projects-scrollbar">
      @foreach ($projects as $project)
        <div data-project-card class="snap-start shrink-0 w-[82%] sm:w-[270px] md:w-[280px] border border-secondary rounded-xl flex flex-col justify-between overflow-hidden">
          <div>
            <div class="h-44 sm:h-40 w-full bg-secondary/40">
              <img src="{{ asset($project['image']) }}" alt="{{ $project['title'] }}" class="w-full h-full object-cover object-top" />
            </div>

            <div class="p-4">
              @if (! empty($project['subtitle']) || ! empty($project['period']))
                <p class="text-accents text-xs font-contentFont mb-1">
                  {{ collect([$project['subtitle'] ?? null, $project['period'] ?? null])->filter()->implode(' • ') }}
                </p>
              @endif
              <h3 class="text-white text-base sm:text-lg leading-snug @if (! empty($project['description'])) mb-2 @endif">{{ $project['title'] }}</h3>
              @if (! empty($project['description']))
                <p class="text-gray-300 text-xs sm:text-sm leading-relaxed">{{ $project['description'] }}</p>
              @endif
            </div>
          </div>

          @if (! empty($project['tools']))
            <div class="px-4 pb-4 flex flex-wrap gap-1.5">
              @foreach ($project['tools'] as $tool)
                <span class="skill-badge">{{ $tool }}</span>
              @endforeach
            </div>
          @endif
        </div>
      @endforeach
    </div>

    <!-- Education -->
    <div class="flex nav-badge gap-2 scroll-mt-6" id="education">
      <i data-lucide="graduation-cap" class="w-4 h-4"></i>
      <p>Education</p>
    </div>

    @foreach ($educations as $education)
      <div @class([
          'py-4 sm:py-5 border-secondary',
          'mt-2 sm:mt-4 border-y' => $loop->first,
          'border-b' => ! $loop->first && ! $loop->last,
          'mb-4 sm:mb-5 border-b' => $loop->last,
      ])>
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-1 sm:gap-4 mx-1 sm:mx-3">
          <div>
            <h3 class="text-white">{{ $education['institution'] }}</h3>
            <p class="text-gray-400 text-xs">{{ $education['location'] }}</p>
          </div>
          <p class="text-accents sm:text-white font-headerFont font-bold text-sm sm:text-lg lg:text-xl shrink-0">{{ $education['period'] }}</p>
        </div>
        <p class="text-sm sm:text-base text-white mx-1 sm:mx-3 mt-2">{{ $education['program'] }}</p>
        @if (! empty($education['thesis']))
          <p class="text-xs sm:text-sm text-gray-300 mx-1 sm:mx-3 mt-1">{{ $education['thesis'] }}</p>
        @endif
      </div>
    @endforeach

    <!-- Training & Certification -->
    <div class="flex nav-badge gap-2 scroll-mt-6" id="training">
      <i data-lucide="award" class="w-4 h-4"></i>
      <p>Training &amp; Certification</p>
    </div>

    @foreach ($trainings as $training)
      <div @class([
          'py-4 sm:py-5 border-secondary',
          'mt-2 sm:mt-4 border-y' => $loop->first,
          'border-b' => ! $loop->first && ! $loop->last,
          'mb-4 sm:mb-5 border-b' => $loop->last,
      ])>
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-baseline gap-1 sm:gap-4 mx-1 sm:mx-3">
          <h3 class="text-white text-lg sm:text-xl">{{ $training['title'] }}</h3>
          <p class="text-accents sm:text-white font-headerFont font-semibold text-sm sm:text-base lg:text-lg shrink-0">{{ $training['period'] }}</p>
        </div>
        <p class="text-sm text-gray-300 mx-1 sm:mx-3 mt-1">{{ $training['provider'] }}</p>
      </div>
    @endforeach

    @include('partials.activity-stats', [
        'githubStats' => $githubStats,
        'chessStats' => $chessStats,
    ])
  </div>

  <script>
    window.__portfolioWords = @json($typewriterWords);
  </script>
</body>

</html>
